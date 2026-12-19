<?php

namespace App\Support;

use App\Models\User;

class AssignedDocumentSigners
{
    /** Each slot defines its account, document field prefix, and printed title. */
    public static function fields(array $slots, array $savedFields = []): array
    {
        $accounts = User::query()->with('principalAccount')->where('status', User::STATUS_ACTIVE)
            ->whereIn('user_id', array_column($slots, 0))->get()->keyBy('user_id');
        $fields = [];
        foreach ($slots as [$code, $field, $title]) {
            $fields[$field.'_name'] = $accounts->get($code)?->documentSignerName();
            $fields[$field.'_designation'] = filled($savedFields[$field.'_designation'] ?? null) ? $savedFields[$field.'_designation'] : $title;
        }
        return $fields;
    }
}
