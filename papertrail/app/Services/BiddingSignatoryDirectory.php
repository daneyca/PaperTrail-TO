<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;

class BiddingSignatoryDirectory
{
    private const ROLES = [
        'bac_secretariat' => User::ROLE_BAC_SECRETARIAT,
        'bac_chairperson' => User::ROLE_BAC_CHAIR,
        'bac_vice_chairperson' => User::ROLE_BAC_VICE_CHAIRPERSON,
        'bac_member' => User::ROLE_BAC_MEMBER,
        'twg' => User::ROLE_BAC_MEMBER,
        'hope' => User::ROLE_APPROVING_AUTHORITY,
    ];

    private array $rosters = [];

    public function choices(string $role): Collection
    {
        if (! isset(self::ROLES[$role])) {
            return collect();
        }

        $duty = self::ROLES[$role];
        return $this->rosters[$duty] ??= User::forWorkflowRole($duty)
            ->where('status', User::STATUS_ACTIVE)->with('principalAccount')->orderBy('user_id')->get();
    }

    public function usual(string $role, string $slot, ?User $preparer): ?User
    {
        $accounts = $this->choices($role);
        $code = match ($role) {
            'hope' => 'MO-001',
            'bac_chairperson' => 'BACCHAIR-001',
            'bac_vice_chairperson' => 'BACVICE-001',
            'bac_secretariat' => $preparer?->user_id,
            'bac_member' => match ($slot) {
                'bac_member_1', 'member_2' => 'BACMEM-002',
                'bac_member_2', 'member_3' => 'BACMEM-001',
                'bac_member_3', 'member_1' => 'BACMEM-003',
                default => null,
            },
            default => null,
        };

        return ($code ? $accounts->firstWhere('user_id', $code) : null)
            ?? ($accounts->count() === 1 ? $accounts->first() : null);
    }
}
