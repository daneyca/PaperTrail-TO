<label class="form-field no-print">Procurement Officer
    <select name="procurement_officer_user_id" data-rfq-officer>
        <option value="">Select signing account</option>
        @foreach (app(\App\Services\RfqSupplierWorkflowService::class)->officerChoices() as $officer)
            <option value="{{ $officer->id }}" data-name="{{ $officer->documentSignerName() }}" @selected((string) old('procurement_officer_user_id', $rfq->procurement_officer_user_id) === (string) $officer->id)>{{ $officer->documentSignerName() ?: $officer->name }} · {{ $officer->user_id }}</option>
        @endforeach
    </select>
</label>
@once
<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-rfq-officer]').forEach(select => {
            const update = () => {
                const cell = select.form?.querySelector('[data-field="procurement_officer_name"]');
                if (cell) cell.textContent = select.selectedOptions[0]?.dataset.name || '';
            };
            select.addEventListener('change', update);
            update();
        });
    });
</script>
@endonce
