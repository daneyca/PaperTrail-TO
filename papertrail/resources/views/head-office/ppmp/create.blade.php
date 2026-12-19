@extends('layouts.dashboard')

@section('title', 'Create PPMP | PaperTrail')

@section('content')
    <form
        method="POST"
        action="{{ route('head-office.ppmp.store') }}"
        class="ppmp-builder-form"
        enctype="multipart/form-data"
        data-document-autosave
        data-autosave-scope="head-office.ppmp"
        data-autosave-record="new"
        data-autosave-add-button="[data-add-ppmp-row]"
        data-autosave-load-url="{{ route('document-autosaves.show') }}"
        data-autosave-store-url="{{ route('document-autosaves.store') }}"
        data-autosave-delete-url="{{ route('document-autosaves.destroy') }}"
    >
        @include('head-office.ppmp._form', ['useDocumentCreateFlow' => false])
    </form>
@endsection
