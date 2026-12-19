<?php

namespace App\Services;

use App\Models\User;

class AppSignatoryDirectory
{
    public function designation(?string $designation): array
    {
        $normalized = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', ' ', (string) $designation)));

        return match ($normalized) {
            'bac secretariat' => [
                'title' => 'BAC Secretariat',
                'office' => 'Bids and Awards Committee Secretariat',
                'role_code' => 'bac_secretariat',
                'role_name' => User::ROLE_BAC_SECRETARIAT,
                'account_code' => 'BACSEC-003',
                'office_code' => 'BACSEC',
            ],
            'bac chair' => [
                'title' => 'BAC Chair',
                'office' => 'Bids and Awards Committee',
                'role_code' => 'bac_chair',
                'role_name' => User::ROLE_BAC_CHAIR,
                'account_code' => 'BACCHAIR-001',
                'office_code' => 'BAC',
            ],
            'bac vice chairperson' => [
                'title' => 'BAC Vice Chairperson',
                'office' => 'Bids and Awards Committee',
                'role_code' => 'bac_vice_chairperson',
                'role_name' => User::ROLE_BAC_VICE_CHAIRPERSON,
                'account_code' => 'BACVICE-001',
                'office_code' => 'BAC',
            ],
            'bac member' => [
                'title' => 'BAC Member',
                'office' => 'Bids and Awards Committee',
                'role_code' => 'bac_member',
                'role_name' => User::ROLE_BAC_MEMBER,
                'account_code' => 'BACMEM-001',
                'office_code' => 'BAC',
            ],
            'budget officer', 'municipal budget officer' => [
                'title' => 'Budget Officer',
                'office' => 'Municipal Budget Office',
                'role_code' => 'budget_officer',
                'role_name' => User::ROLE_BUDGET,
                'account_code' => 'MBO-001',
            ],
            'accounting officer', 'municipal accountant' => [
                'title' => 'Accounting Officer',
                'office' => 'Municipal Accounting Office',
                'role_code' => 'accounting_officer',
                'role_name' => User::ROLE_ACCOUNTING,
                'account_code' => 'ACC-001',
            ],
            'municipal mayor' => [
                'title' => 'Municipal Mayor',
                'office' => 'Office of the Municipal Mayor',
                'role_code' => 'head_office',
                'role_name' => User::ROLE_HEAD_OFFICE,
                'account_code' => 'MO-001',
                'office_code' => 'MO',
            ],
            'head of office end user' => [
                'title' => 'Head of Office',
                'role_code' => 'head_office',
                'role_name' => User::ROLE_HEAD_OFFICE,
            ],
            'head of the procuring entity' => [
                'title' => 'Head of the Procuring Entity',
                'office' => 'Office of the Municipal Mayor',
                'role_code' => 'approving_authority',
                'role_name' => User::ROLE_APPROVING_AUTHORITY,
                'account_code' => 'MO-001',
                'office_code' => 'MO',
            ],
            'procurement controller', 'pr numbering staff' => [
                'title' => 'Procurement Controller',
                'role_code' => 'pr_numbering_staff',
                'role_name' => User::ROLE_PR_NUMBERING,
                'account_code' => User::PROCUREMENT_CONTROLLER_USER_ID,
            ],
            default => [],
        };
    }

    public function signer(array $designation): ?User
    {
        $code = $designation['account_code'] ?? null;
        return $code ? User::where('user_id', $code)->where('status', User::STATUS_ACTIVE)->first() : null;
    }
}
