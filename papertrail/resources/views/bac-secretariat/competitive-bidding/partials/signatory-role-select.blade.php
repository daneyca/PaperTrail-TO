@php
    $internalSignatoryRoleOptions = [
        'bac_secretariat' => 'BAC Secretariat',
        'twg' => 'Technical Working Group',
        'bac_chairperson' => 'BAC Chairperson',
        'bac_vice_chairperson' => 'BAC Vice-Chairperson',
        'bac_member' => 'BAC Member',
        'hope' => 'Municipal Mayor / HOPE',
    ];
    $supplierSignatoryRoleOption = [
        'supplier' => 'Supplier / Contractor',
    ];

    $onlySupplier = (bool) ($onlySupplier ?? false);
    $includeSupplier = (bool) ($includeSupplier ?? false);

    $signatoryRoleOptions = match (true) {
        $onlySupplier => $supplierSignatoryRoleOption,
        $includeSupplier => $internalSignatoryRoleOptions + $supplierSignatoryRoleOption,
        default => $internalSignatoryRoleOptions,
    };

    if ($fixedPreparer ?? false) {
        $signatoryRoleOptions = ['bac_secretariat' => 'BAC Secretariat'];
    }
    $selectedRole = $selected ?? 'bac_secretariat';

    if (! array_key_exists($selectedRole, $signatoryRoleOptions)) {
        $selectedRole = array_key_first($signatoryRoleOptions);
    }
@endphp

<span class="cb-signatory-role-print" data-cb-signatory-role-print>{{ $signatoryRoleOptions[$selectedRole] ?? 'Select role' }}</span>
<select class="cb-signatory-role-select no-print" data-cb-signatory-role aria-label="Signatory role">
    @foreach ($signatoryRoleOptions as $roleKey => $roleLabel)
        <option value="{{ $roleKey }}" @selected($selectedRole === $roleKey)>{{ $roleLabel }}</option>
    @endforeach
</select>
@if (! $onlySupplier && ! ($fixedPreparer ?? false))
    @php($directory = app(\App\Services\BiddingSignatoryDirectory::class))
    <label class="no-print" data-cb-person-picker>
        Signer account
        <select data-cb-recipient-user-id aria-label="Signer account">
            <option value="">Choose signer</option>
            @foreach ($signatoryRoleOptions as $roleKey => $roleLabel)
                @php($usual = $directory->usual($roleKey, $slot ?? '', auth()->user()))
                @foreach ($directory->choices($roleKey) as $person)
                    <option value="{{ $person->id }}" data-role="{{ $roleKey }}" data-name="{{ $person->documentSignerName() }}"
                        @if ($usual?->is($person)) data-usual @endif
                        @selected($roleKey === $selectedRole && $usual?->is($person)) @disabled($roleKey !== $selectedRole)>
                        {{ $person->user_id }} — {{ $person->documentSignerName() ?: 'Name needed in profile' }}
                    </option>
                @endforeach
            @endforeach
        </select>
    </label>
@endif
