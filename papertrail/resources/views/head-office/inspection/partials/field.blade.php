@php
    $fieldType = $type ?? 'text';
    $fieldPlaceholder = $placeholder ?? (str_ends_with($name, '_name') ? 'Enter Name' : 'Enter ' . strtolower($label));
@endphp
<input class="iar-field" type="{{ $fieldType }}" name="{{ $name }}" aria-label="{{ $label }}" value="{{ old($name, $value) }}" @if ($fieldType === 'text') placeholder="{{ $fieldPlaceholder }}" maxlength="{{ $maxlength ?? 255 }}" @endif @required($required ?? false)>
