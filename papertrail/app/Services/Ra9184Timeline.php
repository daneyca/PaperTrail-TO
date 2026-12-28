<?php

namespace App\Services;

use App\Models\CompetitiveBiddingRecord;
use Carbon\CarbonImmutable;

final class Ra9184Timeline
{
    public const DATES = [
        'published' => 'First publication',
        'posted' => 'PhilGEPS posting starts',
        'last' => 'Last continuous posting day',
        'shortlist' => 'Consultants shortlisted',
        'conference' => 'Pre-bid conference',
        'deadline' => 'Bid submission deadline',
        'evaluated' => 'Evaluation completed',
    ];

    public const TYPES = ['goods' => 'Goods', 'infrastructure' => 'Infrastructure', 'consulting' => 'Consulting services'];

    // 2016 revised IRR, July 2024 edition. GPPB Circular 01-2025, section 5.1.
    public function check(CompetitiveBiddingRecord $record, array $input): array
    {
        $issues = [];
        $limits = [];
        $date = static fn ($value) => $value ? CarbonImmutable::parse($value, 'Asia/Manila')->startOfDay() : null;
        foreach (self::DATES as $key => $label) {
            $d[$key] = $date($input[$key] ?? null);
        }
        $published = $d['published'];
        $posted = $d['posted'];
        $last = $d['last'];
        $conference = $d['conference'];
        $deadline = $d['deadline'];
        $evaluated = $d['evaluated'];
        $opening = $date($record->bid_opening_date?->toDateString());
        $kind = $input['category'] ?? null;
        $consulting = $kind === 'consulting';
        $abc = $record->approved_budget;
        if (!$published) {
            $issues[] = 'Enter the original publication date to determine which rules apply.';
        } elseif ($published->toDateString() >= '2025-02-25') {
            return ['issues' => ['Outside RA 9184 coverage under GPPB Circular 01-2025 §5.1. Review under RA 12009. No RA 9184 finding was made.'], 'limits' => []];
        }
        if (!$kind) {
            $issues[] = 'Select the procurement category.';
        }
        if (!$abc || $abc <= 0) {
            $issues[] = 'A positive approved budget is needed to check the conference and submission rules.';
        }
        if (!$posted || !$last) {
            $issues[] = '§21.2.1 • Enter both PhilGEPS posting dates.';
        }
        if ($posted && $published && !$posted->equalTo($published)) {
            $issues[] = '§21.2.1 • Standard posting must start on the advertisement date. Review any exception separately.';
        }
        if ($posted) {
            $end = $posted->addDays(6);
            $limits['Seven consecutive posting days through'] = $end->toDateString();
            if ($last && $last->lt($end)) {
                $issues[] = '§21.2.1 • Keep the notice posted for seven calendar days including the first day, through '.$end->toDateString().'.';
            }
        }
        if (!$deadline) {
            $issues[] = '§25.5 • Enter the deadline for receipt of bids.';
        }
        if ($consulting && !$d['shortlist']) {
            $issues[] = '§22.2 • Enter the shortlist date for consulting services.';
        }
        if ($consulting && $d['shortlist'] && (($posted && $d['shortlist']->lt($posted)) || ($deadline && $d['shortlist']->gt($deadline)))) {
            $issues[] = 'Review the shortlist date. It must fall between publication and bid submission.';
        }
        if (($abc >= 1000000 || !empty($input['extended'])) && !$conference) {
            $issues[] = $abc >= 1000000 ? '§22.1 • A pre-bid conference is required for an ABC of PHP 1,000,000 or more.' : '§22.2 • Enter the conference date for the extended period.';
        }
        $anchor = $consulting ? $d['shortlist'] : $posted;
        if ($conference || $abc >= 1000000) {
            if ($anchor && $kind) {
                $first = $anchor->addDays(7);
                $limits['Earliest conference'] = $first->toDateString();
                if ($conference && $conference->lt($first)) {
                    $issues[] = '§22.2 • Allow seven days after '.($consulting ? 'shortlisting' : 'PhilGEPS posting').'. Earliest conference is '.$first->toDateString().'.';
                }
            }
            $lead = !empty($input['extended']) ? 30 : 12;
            if ($deadline) {
                $latest = $deadline->subDays($lead);
                $limits['Latest conference'] = $latest->toDateString();
                if ($conference && $conference->gt($latest)) {
                    $issues[] = "§22.2 • Allow at least $lead calendar days before submission. Hold the conference by ".$latest->toDateString().'.';
                }
            }
        }

        // Section 38.2 advances deadlines only. Minimum intervals remain calendar days.
        $holidays = preg_split('/[\s,]+/', trim($input['holidays'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
        $working = static function ($day) use ($holidays) {
            while ($day->isWeekend() || in_array($day->toDateString(), $holidays, true)) {
                $day = $day->addDay();
            }
            return $day;
        };
        if ($last && $kind && ($kind !== 'infrastructure' || $abc > 0)) {
            $max = match ($kind) {
                'goods' => 45,
                'infrastructure' => $abc <= 50000000 ? 50 : 65,
                'consulting' => 75,
            };
            $due = $working($last->addDays($max));
            $limits["Submission limit ($max days)"] = $due->toDateString();
            if ($deadline && ($deadline->gt($due) || $deadline->lt($last))) {
                $issues[] = "§25.5 • Check the deadline against the last posting day and the $max-day maximum. Latest submission is ".$due->toDateString().'.';
            }
        }
        if ($deadline && $opening && $opening->lt($deadline)) {
            $issues[] = 'The recorded bid opening precedes the submission deadline. Review both dates.';
        }
        if (!$evaluated && (!$deadline || !$kind)) {
            $issues[] = 'Enter the evaluation completion date.';
        }
        if ($deadline && $kind) {
            $days = $consulting ? 21 : 7;
            $section = $consulting ? '33.4' : '32.4';
            $due = $working($deadline->addDays($days));
            $limits["Evaluation limit ($days days)"] = $due->toDateString();
            if (!$evaluated) {
                $issues[] = CarbonImmutable::today('Asia/Manila')->gt($due)
                    ? "§$section • Evaluation deadline passed on ".$due->toDateString().'. Completion is unrecorded.'
                    : 'Enter the evaluation completion date.';
            } elseif ($evaluated && $evaluated->gt($due)) {
                $issues[] = "§$section • Evaluation exceeds the $days-day window from bid submission. Due by ".$due->toDateString().'.';
            }
            if ($evaluated && ($evaluated->lt($deadline) || ($opening && $evaluated->lt($opening)))) {
                $issues[] = 'Evaluation cannot finish before the submission deadline or recorded opening.';
            }
        }
        return compact('issues', 'limits');
    }
}
