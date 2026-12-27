<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Research\LocalTesseract;
use App\Services\Research\OcrMetrics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

class OcrEvaluationController extends Controller
{
    private function directory(Request $request): string
    {
        abort_unless(app()->environment(['local', 'testing']) && $request->user()->roleSlug() === 'admin', 403);

        return storage_path('app/private/ocr-evaluation/workspace/'.$request->user()->getKey());
    }

    public function index(Request $request)
    {
        $dir = $this->directory($request);
        $rows = [];
        foreach (File::glob("$dir/PR*.json") as $path) {
            $id = basename($path, '.json');
            $rows[$id] = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);
        }
        $selected = $request->query('id');
        abort_if($selected !== null && (! is_string($selected) || ! isset($rows[$selected])), 404);
        $counts = collect($rows)->pluck('counts')->filter();
        $pooled = [];
        foreach (['char_reference', 'word_reference', 'char_errors', 'word_errors'] as $key) {
            $pooled[$key] = $counts->sum($key);
        }

        return view('admin.ocr.index', [
            'rows' => $rows, 'selected' => $selected, 'current' => $rows[$selected] ?? null,
            'scored' => $counts->count(), 'rates' => OcrMetrics::rates($pooled),
        ]);
    }

    public function store(Request $request)
    {
        $dir = $this->directory($request);
        $id = $request->validate(['id' => ['required', 'string', 'regex:/^PR[0-9]{3,8}$/D']])['id'];
        $path = "$dir/$id.json";
        if ($request->input('action') === 'recognize') {
            abort_unless(is_file($path), 404);
            $row = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);
            abort_if(isset($row['counts']) || ! empty($row['output']), 409);
            $scan = $dir.'/'.$row['hash'].'.scan';
            abort_unless(is_file($scan) && hash_file('sha256', $scan) === ($row['hash'] ?? null), 422);
            try {
                $recognized = app(LocalTesseract::class)->recognize($scan);
            } catch (\RuntimeException $e) {
                return redirect()->route('admin.ocr.index', ['id' => $id])->withErrors(['ocr' => $e->getMessage()]);
            }
            $row['output'] = $recognized['text'];
            $row['engine'] = $recognized['version'].' (eng, PSM 4)';
            $row['recognized_at'] = now('Asia/Manila')->format('M d, Y h:i:s A');
            File::replace($path, json_encode($row, JSON_THROW_ON_ERROR));
        } elseif ($request->input('action') === 'upload') {
            $request->validate([
                'authorized' => 'accepted', 'quality' => 'required|in:Clear,Fair,Poor',
                'scan' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
            ]);
            $scan = $request->file('scan');
            $hash = hash_file('sha256', $scan->getRealPath());
            File::ensureDirectoryExists($dir, 0700);
            $lock = fopen("$dir/upload.lock", 'c');
            try {
                abort_unless(flock($lock, LOCK_EX), 503);
                if (file_exists($path) || file_exists("$dir/$hash.scan")) {
                    throw ValidationException::withMessages(['scan' => 'This ID or scan is already saved. Select it in the list.']);
                }
                $scan->move($dir, "$hash.scan");
                try {
                    File::replace($path, json_encode(['quality' => $request->quality, 'hash' => $hash], JSON_THROW_ON_ERROR));
                } catch (\Throwable $e) {
                    File::delete("$dir/$hash.scan");
                    throw $e;
                }
            } finally {
                fclose($lock);
            }
        } else {
            abort_unless(is_file($path), 404);
            $data = $request->validate([
                'action' => 'required|in:compare', 'verified' => 'accepted',
                'reference' => 'required|file|max:128',
            ]);
            $row = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);
            abort_if(isset($row['counts']), 409);
            if ($request->hasFile('output')) {
                abort_if(isset($row['recognized_at']), 409);
                $request->validate(['output' => 'file|max:128', 'engine' => 'required|string|max:120']);
                $text = $request->file('output')->get();
                if (! mb_check_encoding($text, 'UTF-8') || str_contains($text, "\0") || ! preg_match('/\.txt$/iD', $request->file('output')->getClientOriginalName())) {
                    throw ValidationException::withMessages(['output' => 'Choose a UTF-8 plain text (.txt) file.']);
                }
                $row['output'] = preg_replace('/^\xEF\xBB\xBF/', '', $text);
                $row['engine'] = $request->input('engine', 'Manually supplied OCR output');
            }
            if (! isset($row['output']) || trim($row['output']) === '') {
                throw ValidationException::withMessages(['output' => 'Run local OCR first or provide an actual OCR output file.']);
            }
            $text = $data['reference']->get();
            if (! mb_check_encoding($text, 'UTF-8') || str_contains($text, "\0") || ! preg_match('/\.txt$/iD', $data['reference']->getClientOriginalName())) {
                throw ValidationException::withMessages(['reference' => 'Choose a UTF-8 plain text (.txt) file.']);
            }
            $row['reference'] = preg_replace('/^\xEF\xBB\xBF/', '', $text);
            $a = OcrMetrics::normalize($row['reference']);
            $b = OcrMetrics::normalize($row['output']);
            if ($a === '' || mb_strlen($a) * mb_strlen($b) > 25000000) {
                throw ValidationException::withMessages(['reference' => 'Use a nonempty reference. For long comparisons use the offline command.']);
            }
            $row['counts'] = OcrMetrics::compare($a, $b);
            $row['rates'] = OcrMetrics::rates($row['counts']);
            $row['date'] = now('Asia/Manila')->format('M d, Y h:i A');
            File::replace($path, json_encode($row, JSON_THROW_ON_ERROR));
        }

        return redirect()->route('admin.ocr.index', ['id' => $id]);
    }
}
