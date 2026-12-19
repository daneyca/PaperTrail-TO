@extends('layouts.dashboard')

@section('title', 'Create Supplemental APP | PaperTrail')

@section('content')
    <section class="dashboard-hero admin-users-hero">
        <div>
            <p class="eyebrow">BAC Secretariat</p>
            <h1>Create Supplemental APP</h1>
        </div>

        <a href="{{ $sourceDocument ? route('bac-secretariat.pr.show', $sourceDocument) : route('bac-secretariat.supplemental-apps.index') }}" class="dashboard-action secondary-action">Back</a>
    </section>

    <form
        method="POST"
        action="{{ route('bac-secretariat.supplemental-apps.store') }}"
        class="supplemental-app-form supplemental-official-form-wrapper document-create-flow"
        data-document-create-flow
        data-document-create-autoshow="{{ $errors->any() ? 'true' : 'false' }}"
        data-document-autosave data-autosave-scope="bac-secretariat.supplemental-app" data-autosave-record="new"
        data-autosave-add-button="[data-supplemental-add-row]"
        data-autosave-load-url="{{ route('document-autosaves.show') }}" data-autosave-store-url="{{ route('document-autosaves.store') }}"
        data-autosave-delete-url="{{ route('document-autosaves.destroy') }}"
    >
        @include('bac-secretariat.supplemental-apps._form', [
            'useDocumentCreateFlow' => true,
            'recentDrafts' => $recentDrafts ?? collect(),
        ])
    </form>
@endsection
