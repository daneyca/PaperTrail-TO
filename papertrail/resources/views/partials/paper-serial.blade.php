@if ($paper->exists && $paper->getKey())
@php
    $printer = app(\App\Services\PaperSerial::class);
    $serial = $printer->serial($paper);
    $url = route('paper.verify',[$paper instanceof \App\Models\BacResolution ? 'bac' : 'pr',$paper->id,$serial]);
@endphp
<div style="display:flex;align-items:center;justify-content:center;break-inside:avoid;background:white;color:black" contenteditable="false">
    <svg data-paper-qr="{{ $url }}" style="width:24mm;height:24mm" aria-label="Scan to verify record"></svg>
    <div style="text-align:center;font:9pt monospace"><svg style="display:block;width:83mm;height:9mm" viewBox="0 0 310 30" preserveAspectRatio="none"><path fill="black" d="{{ $printer->bars($serial) }}"/></svg>{{ $serial }}</div>
</div>
@once
<script src="{{ asset('js/paper-qr.js') }}" defer></script>
@endonce
@endif
