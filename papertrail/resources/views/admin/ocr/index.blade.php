@extends('layouts.dashboard')
@section('title', 'OCR Evaluation | PaperTrail')
@push('page-styles')
<style>
.ocr-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,330px),1fr));gap:16px}
.ocr-box{padding:18px;min-width:0;display:grid;gap:12px;align-content:start}
.ocr-box h2{font-size:1rem;margin:0}
.ocr-box form,.ocr-box label{display:grid;gap:8px;min-width:0}
.ocr-box form{gap:14px}
.ocr-box input:not([type=checkbox]),.ocr-box select,.ocr-text{box-sizing:border-box;width:100%;min-width:0;padding:9px;border:1px solid #99aacc77;border-radius:8px;background:transparent;color:inherit}
.ocr-text{white-space:pre-wrap;overflow-wrap:anywhere;max-height:260px;overflow:auto;font:inherit}
.ocr-box a{display:flex;justify-content:space-between;padding:9px;gap:8px;border-bottom:1px solid #99aacc55;color:inherit}
.ocr-box a[aria-current=true]{background:#347aff18}
.ocr-box .ocr-check{display:flex;align-items:center}
.ocr-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.ocr-box .ocr-heading a{color:#10213c;background:#ffbd23;border:0;border-radius:9px;padding:10px 16px;font-weight:700;text-decoration:none}
.ocr-history{max-height:320px;overflow:auto}
</style>
@endpush
@section('content')
    @php($pct = fn($value) => $value === null ? '—' : number_format($value, 2).'%')
    <section class="dashboard-hero admin-users-hero">
        <div>
            <p class="eyebrow">AI Center · Private workspace</p>
            <h1>OCR Evaluation</h1>
            <p>Save a new scan or open a saved record from My scans. For PDFs, upload the original OCR text.</p>
        </div>
    </section>
    <section class="stat-grid stat-grid-modern notification-summary-strip" aria-label="Combined results">
        <x-dashboard.stat-card :value="$scored.' / '.count($rows)" label="Compared / uploaded" accent="navy" />
        <x-dashboard.stat-card :value="$pct($rates['cer_pct'])" label="Character error rate" accent="blue" />
        <x-dashboard.stat-card :value="$pct($rates['wer_pct'])" label="Word error rate" accent="gold" />
        <x-dashboard.stat-card :value="$pct($rates['character_accuracy_pct'])" label="Derived character accuracy" accent="green" />
    </section>
    @if ($errors->any())
        <div class="table-panel ocr-box" role="alert">{{ $errors->first() }}</div>
    @endif
    <div class="ocr-grid">
        @unless ($current)
        <section class="table-panel ocr-box">
            <h2>Add a scanned Purchase Request</h2>
            <form action="{{ route('admin.ocr.store') }}" method="post" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="action" value="upload">
                <label>Anonymous ID<input name="id" required pattern="PR[0-9]{3,8}" placeholder="Enter an unused ID, e.g. PR002"></label>
                <label>Scan quality<select name="quality" required><option value="">Choose quality</option><option>Clear</option><option>Fair</option><option>Poor</option></select></label>
                <label>Scan · PDF, JPG or PNG up to 10 MB<input type="file" name="scan" accept=".pdf,.jpg,.jpeg,.png" required></label>
                <label class="ocr-check"><input type="checkbox" name="authorized" required> I have permission to use this distinct PR for evaluation.</label>
                <button class="dashboard-action" type="submit">Save scan</button>
            </form>
        </section>
        @endunless
        <section class="table-panel ocr-box ocr-history">
            <h2>My scans</h2>
            <p>These comparisons are separate from the offline study inventory. Only compared scans contribute to the rates above.</p>
            @forelse ($rows as $id => $item)
                <a href="{{ route('admin.ocr.index',['id'=>$id]) }}" aria-current="{{ $selected === $id ? 'true' : 'false' }}">
                    <strong>{{ $id }} · {{ $item['quality'] }}</strong>
                    {{ isset($item['rates']) ? 'CER '.$pct($item['rates']['cer_pct']).' · WER '.$pct($item['rates']['wer_pct']) : 'Awaiting text' }}
                </a>
            @empty
                <p>Your saved scans will appear here. Add one to start a comparison.</p>
            @endforelse
        </section>
    </div>
    @if ($current)
        <section class="table-panel ocr-box">
            <div class="ocr-heading">
                <h2>{{ $selected }} · {{ isset($current['rates']) ? 'Comparison results' : 'Compare text' }}</h2>
                <a href="{{ route('admin.ocr.index') }}">+ New scan</a>
            </div>
            @if (isset($current['rates']))
                <p>{{ $current['engine'] }} · {{ $current['date'] ?? $current['recognized_at'] ?? '' }} PHT</p>
                <p>Character errors {{ $current['counts']['char_errors'] }} / {{ $current['counts']['char_reference'] }} ({{ $pct($current['rates']['cer_pct']) }}) · Word errors {{ $current['counts']['word_errors'] }} / {{ $current['counts']['word_reference'] }} ({{ $pct($current['rates']['wer_pct']) }})</p>
                <div class="ocr-grid">
                    @foreach (['reference'=>'Verified transcription','output'=>'Original OCR output'] as $key=>$title)
                        <div><strong>{{ $title }}</strong><pre class="ocr-text">{{ $current[$key] }}</pre></div>
                    @endforeach
                </div>
            @else
                @if (empty($current['output']))
                    <form action="{{ route('admin.ocr.store') }}" method="post">
                        @csrf
                        <input type="hidden" name="id" value="{{ $selected }}">
                        <input type="hidden" name="action" value="recognize">
                        <button type="submit" class="dashboard-action">Run local OCR</button>
                    </form>
                @endif
                <form action="{{ route('admin.ocr.store') }}" method="post" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="id" value="{{ $selected }}">
                    <input type="hidden" name="action" value="compare">
                    <label>OCR output source<input name="engine" maxlength="120" value="{{ $current['engine'] ?? '' }}" placeholder="Automatic OCR fills this after recognition"></label>
                    <div class="ocr-grid">
                        <label>Verified transcription (.txt)<input type="file" name="reference" accept=".txt" required></label>
                        @if (empty($current['output']))
                            <label>Original OCR output (.txt)<input type="file" name="output" accept=".txt"></label>
                        @else
                            <p>Original OCR output saved. You can compare it with the verified reference.</p>
                        @endif
                    </div>
                    <label class="ocr-check"><input type="checkbox" name="verified" required> The reference was independently verified and both files belong to this scan.</label>
                    <button type="submit" class="dashboard-action">Compare text</button>
                </form>
            @endif
        </section>
    @endif
@endsection
