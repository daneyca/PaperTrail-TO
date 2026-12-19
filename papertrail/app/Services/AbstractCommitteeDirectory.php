<?php

namespace App\Services;

use App\Models\User;

class AbstractCommitteeDirectory
{
    public const SLOTS = [
        'bac_chairperson' => ['BACCHAIR-001', 'BAC Chairperson'],
        'bac_vice_chairperson' => ['BACVICE-001', 'BAC Vice Chairperson'],
        'bac_member_1' => ['BACMEM-001', 'BAC Member I'],
        'bac_member_2' => ['BACMEM-002', 'BAC Member II'],
        'bac_member_alternate' => ['BACMEM-003', 'BAC Member III'],
    ];

    public function entries(array $input): array
    {
        $codes = collect($input)->pluck('account_code')->filter()->merge(array_column(self::SLOTS, 0));
        $accounts = User::with(['principalAccount', 'assignedRole'])->where('status', User::STATUS_ACTIVE)->whereIn('user_id', $codes)
            ->get()->filter(fn (User $user) => $user->hasRole(User::ROLE_BAC_CHAIR)
                || $user->hasRole(User::ROLE_BAC_VICE_CHAIRPERSON) || $user->hasRole(User::ROLE_BAC_MEMBER))
            ->keyBy('user_id');
        foreach (self::SLOTS as $key => [$usual, $title]) {
            $entry = $input[$key] ?? [];
            $code = is_array($entry) ? ($entry['account_code'] ?? $usual) : $usual;
            $account = $accounts->get($code);
            $input[$key] = ['name' => $account?->documentSignerName() ?? '', 'account_code' => $account?->user_id ?? '',
                'designation' => is_array($entry) && filled($entry['designation'] ?? '') ? $entry['designation'] : $title];
        }
        return $input;
    }
}
