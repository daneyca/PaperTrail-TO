<?php

namespace App\Console\Commands;

use App\Models\PhilgepsPosting;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\SystemNotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendPhilgepsDeadlineReminders extends Command
{
    protected $signature = 'philgeps:send-deadline-reminders';

    protected $description = 'Send daily PaperTrail reminders for manually recorded PhilGEPS closing deadlines.';

    public function handle(): int
    {
        $now = Carbon::now('Asia/Manila');
        $today = $now->toDateString();
        $deadlineLimit = $now->copy()->addHours(PhilgepsPosting::REMINDER_WINDOW_HOURS);
        $nowUtc = $now->copy()->setTimezone('UTC');
        $deadlineLimitUtc = $deadlineLimit->copy()->setTimezone('UTC');

        $recipients = User::query()
            ->where('status', User::STATUS_ACTIVE)
            ->with('assignedRole.permissions')
            ->get()
            ->filter(fn (User $user): bool => $user->hasPermission('philgeps.monitor'));

        $remindedRecords = 0;
        $sentNotifications = 0;

        PhilgepsPosting::query()
            ->where('status', PhilgepsPosting::STATUS_POSTED)
            ->where('closing_at', '>', $nowUtc->format('Y-m-d H:i:s'))
            ->where('closing_at', '<=', $deadlineLimitUtc->format('Y-m-d H:i:s'))
            ->where(function ($query) use ($today): void {
                $query->whereNull('last_reminder_date')->orWhereDate('last_reminder_date', '<', $today);
            })
            ->orderBy('closing_at')
            ->chunkById(100, function ($postings) use ($recipients, $now, $today, &$remindedRecords, &$sentNotifications): void {
                foreach ($postings as $posting) {
                    $closing = $posting->closing_at?->copy()->setTimezone('Asia/Manila');
                    $message = sprintf(
                        '%s closes on %s Philippine Standard Time. This reminder uses the closing date and time recorded in PaperTrail.',
                        $posting->project_title,
                        $closing?->format('d M Y, h:i A') ?? 'the recorded deadline',
                    );

                    $sentForPosting = 0;
                    foreach ($recipients as $recipient) {
                        $notification = SystemNotificationService::notify(
                            $recipient,
                            'PhilGEPS closing deadline coming up',
                            $message,
                            SystemNotification::TYPE_WARNING,
                            'PhilGEPS Monitoring',
                            $posting,
                            route('bac-secretariat.philgeps.show', $posting),
                        );
                        $sentForPosting += $notification ? 1 : 0;
                    }

                    if ($sentForPosting === 0) {
                        continue;
                    }

                    $posting->forceFill(['last_reminder_date' => $today])->save();
                    AuditLogger::log(
                        'PhilGEPS Monitoring',
                        'Deadline Reminder Sent',
                        'PaperTrail sent a closing-deadline reminder for ' . $posting->project_title . '.',
                        $posting,
                        null,
                        ['reminder_date' => $today, 'recipient_count' => $sentForPosting, 'timezone' => 'Asia/Manila'],
                        'info',
                    );

                    $remindedRecords++;
                    $sentNotifications += $sentForPosting;
                }
            });

        $this->info("Reminded {$remindedRecords} posting record(s); created {$sentNotifications} in-app notification(s).");

        return self::SUCCESS;
    }
}
