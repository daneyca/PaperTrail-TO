@extends('layouts.dashboard')

@section('title', $pageHeading . ' | PaperTrail')

@push('page-styles')
    <link rel="stylesheet" href="{{ asset('css/philgeps-monitoring.css') }}?v={{ filemtime(public_path('css/philgeps-monitoring.css')) }}">
@endpush

@section('content')
    <section class="dashboard-hero admin-users-hero philgeps-hero">
        <div>
            <p class="eyebrow">BAC Secretariat · PhilGEPS</p>
            <h1>{{ $pageHeading }}</h1>
            <p>Record details after posting or update the monitoring information.</p>
        </div>
        <a class="dashboard-action secondary-action" href="https://notices.philgeps.gov.ph/" target="_blank" rel="noopener noreferrer">Open PhilGEPS <span aria-hidden="true">↗</span></a>
    </section>

    <p class="philgeps-manual-note"><strong>Manual entry:</strong> PaperTrail will not log in to PhilGEPS or verify external postings. Closing reminders use Philippine Standard Time and the deadline recorded below.</p>

    <section class="table-panel philgeps-form-panel">
        <form method="POST" action="{{ $formAction }}" enctype="multipart/form-data" class="philgeps-form">
            @csrf
            @if ($formMethod !== 'POST')
                @method($formMethod)
            @endif

            <div class="philgeps-form-grid">
                <label>
                    <span>Related procurement document <b>*</b></span>
                    <select name="related_document_type" id="related-document-type" required>
                        <option value="">Select document type</option>
                        @foreach ($documentTypes as $type)
                            <option value="{{ $type['value'] }}" @selected($selectedDocumentType === $type['value'])>{{ $type['label'] }}</option>
                        @endforeach
                    </select>
                    @error('related_document_type')<small class="philgeps-field-error">{{ $message }}</small>@enderror
                </label>

                <label>
                    <span>PaperTrail document <b>*</b></span>
                    <select name="related_document_id" id="related-document-id" required>
                        <option value="">Select a document</option>
                        @foreach ($documentOptions as $option)
                            <option value="{{ $option['id'] }}" data-type="{{ $option['type'] }}" data-title="{{ $option['title'] }}" @selected((string) $selectedDocumentId === (string) $option['id'] && $selectedDocumentType === $option['type'])>{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                    @error('related_document_id')<small class="philgeps-field-error">{{ $message }}</small>@enderror
                </label>

                <label class="philgeps-field-wide">
                    <span>Project title <b>*</b></span>
                    <input type="text" name="project_title" id="project-title" value="{{ $projectTitle }}" maxlength="255" placeholder="Project title from the linked document" required>
                    @error('project_title')<small class="philgeps-field-error">{{ $message }}</small>@enderror
                </label>

                <label>
                    <span>PhilGEPS reference number</span>
                    <input type="text" name="philgeps_reference_number" value="{{ old('philgeps_reference_number', $posting?->philgeps_reference_number) }}" maxlength="120" placeholder="Enter the reference shown on PhilGEPS">
                    @error('philgeps_reference_number')<small class="philgeps-field-error">{{ $message }}</small>@enderror
                </label>

                <label>
                    <span>Posting date</span>
                    <input type="date" name="posting_date" value="{{ old('posting_date', $posting?->posting_date?->format('Y-m-d')) }}">
                    @error('posting_date')<small class="philgeps-field-error">{{ $message }}</small>@enderror
                </label>

                <label>
                    <span>Closing date and time (PHT)</span>
                    <input type="datetime-local" name="closing_at" value="{{ old('closing_at', $posting?->closing_at?->copy()->setTimezone('Asia/Manila')->format('Y-m-d\TH:i')) }}">
                    @error('closing_at')<small class="philgeps-field-error">{{ $message }}</small>@enderror
                </label>

                <label>
                    <span>Posting URL</span>
                    <input type="url" name="posting_url" value="{{ old('posting_url', $posting?->posting_url) }}" placeholder="https://notices.philgeps.gov.ph/...">
                    <small>Use the notice link on the official PhilGEPS domain.</small>
                    @error('posting_url')<small class="philgeps-field-error">{{ $message }}</small>@enderror
                </label>

                <label>
                    <span>PaperTrail monitoring status <b>*</b></span>
                    <select name="status" id="philgeps-record-status" required>
                        @foreach ([
                            'pending_posting' => 'Pending Posting',
                            'posted' => 'Posted',
                            'cancelled' => 'Cancelled',
                        ] as $statusValue => $statusLabel)
                            <option value="{{ $statusValue }}" @selected(old('status', $posting?->status ?? 'pending_posting') === $statusValue)>{{ $statusLabel }}</option>
                        @endforeach
                    </select>
                    <small>Closing Soon and Closed are calculated from the entered deadline.</small>
                    @error('status')<small class="philgeps-field-error">{{ $message }}</small>@enderror
                </label>

                <label class="philgeps-field-wide">
                    <span>Proof of posting (PDF, JPG, JPEG, or PNG; maximum 10 MB)</span>
                    <input type="file" name="proof_of_posting" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                    @if ($posting?->attachments?->isNotEmpty())
                        <small>Existing proof files are kept. Uploading another file adds it to this record.</small>
                    @endif
                    @error('proof_of_posting')<small class="philgeps-field-error">{{ $message }}</small>@enderror
                </label>

                <label class="philgeps-field-wide">
                    <span>Remarks</span>
                    <textarea name="remarks" rows="4" maxlength="5000" placeholder="Add a note about this posting">{{ old('remarks', $posting?->remarks) }}</textarea>
                    @error('remarks')<small class="philgeps-field-error">{{ $message }}</small>@enderror
                </label>
            </div>

            <div class="philgeps-form-footer">
                <a class="dashboard-action secondary-action" href="{{ $posting ? route('bac-secretariat.philgeps.show', $posting) : route('bac-secretariat.philgeps.index') }}">Cancel</a>
                <button class="dashboard-action" type="submit">Save Posting Record</button>
            </div>
        </form>
    </section>

    <script>
        (() => {
            const typeSelect = document.getElementById('related-document-type');
            const documentSelect = document.getElementById('related-document-id');
            const titleInput = document.getElementById('project-title');
            if (!typeSelect || !documentSelect || !titleInput) return;

            const filterDocuments = () => {
                const type = typeSelect.value;
                Array.from(documentSelect.options).forEach((option, index) => {
                    if (index === 0) return;
                    option.hidden = Boolean(type && option.dataset.type !== type);
                    option.disabled = option.hidden;
                });
                const selected = documentSelect.selectedOptions[0];
                if (selected?.dataset.type && selected.dataset.type !== type) documentSelect.value = '';
            };

            typeSelect.addEventListener('change', () => {
                filterDocuments();
                documentSelect.value = '';
                titleInput.value = '';
            });
            documentSelect.addEventListener('change', () => {
                const option = documentSelect.selectedOptions[0];
                if (option?.dataset.title) titleInput.value = option.dataset.title;
            });
            filterDocuments();
            if (!titleInput.value && documentSelect.selectedOptions[0]?.dataset.title) {
                titleInput.value = documentSelect.selectedOptions[0].dataset.title;
            }
        })();
    </script>
@endsection
