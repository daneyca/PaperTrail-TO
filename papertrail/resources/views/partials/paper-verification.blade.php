<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>PaperTrail · Verify paper</title>
<main style="font:1rem system-ui;color:#112749;max-width:34rem;margin:10vh auto;padding:2rem;border:1px solid #ccd8ea">
<strong>PaperTrail · {{ $type === 'bac' ? 'BAC Resolution' : 'Purchase Request' }}</strong>
<h1>Record code matches</h1><p>{{ $record->displayNumber() }}</p><code>{{ $serial }}</code>
<p>Compare both numbers with the paper. This confirms the record code only. Check contents and signatures against the authorized original.</p></main></html>