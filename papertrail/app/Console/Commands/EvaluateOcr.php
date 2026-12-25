<?php

namespace App\Console\Commands;

use App\Services\Research\OcrMetrics as Metrics;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use JsonException;

class EvaluateOcr extends Command
{
    protected $signature = 'papertrail:evaluate-ocr {--init : Prepare blank private templates}';

    protected $description = 'Score authorized, previously recorded OCR outputs offline (no recognition or network calls)';

    private const HEADER = ['id', 'pr_key', 'quality', 'pages', 'extension', 'authorized', 'verified', 'status', 'engine', 'version', 'settings', 'extracted_at', 'processing_ms'];

    private const TOTALS = ['scored', 'char_errors', 'char_sub', 'char_del', 'char_ins', 'char_reference', 'word_errors', 'word_sub', 'word_del', 'word_ins', 'word_reference', 'eligible', 'correct', 'incorrect', 'missing', 'unexpected'];

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('Local research use only.');

            return 1;
        }
        $root = storage_path('app/private/ocr-evaluation');
        foreach (['scans', 'references', 'outputs', 'expected', 'actual', 'results', 'redacted', 'logs', 'templates'] as $folder) {
            File::ensureDirectoryExists("$root/$folder", 0700);
        }
        $inventory = "$root/inventory.csv";
        if ($this->option('init')) {
            foreach (['inventory.csv' => implode(',', self::HEADER).PHP_EOL, 'templates/reference.txt' => '',
                'templates/fields.json' => json_encode(array_fill_keys(Metrics::FIELDS, null), JSON_PRETTY_PRINT)] as $name => $template) {
                if (! file_exists("$root/$name")) {
                    File::put("$root/$name", $template);
                }
            }
            $this->info("Private templates ready in $root");

            return 0;
        }
        if (! is_file($inventory)) {
            $this->error('Run with --init first.');

            return 1;
        }
        $stream = fopen($inventory, 'rb');
        $header = fgetcsv($stream, 0, ',', '"', '');
        if ($header) {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        }
        if ($header !== self::HEADER) {
            $this->error('Invalid inventory header.');

            return 1;
        }
        $rows = $seen = $fields = $log = [];
        $stamp = now('Asia/Manila')->format('c');
        $run = now('Asia/Manila')->format('Ymd-His').'-'.bin2hex(random_bytes(3));
        $dir = "$root/results/$run";
        File::ensureDirectoryExists($dir, 0700);
        $line = 1;
        while (($cells = fgetcsv($stream, 0, ',', '"', '')) !== false) {
            $line++;
            if ($cells === [null]) {
                continue;
            }
            $row = ['id' => "line-$line", 'quality' => 'unknown', 'evaluated_at' => $stamp, 'result' => 'invalid_inventory'];
            try {
                if (count($cells) !== count(self::HEADER)) {
                    throw new InvalidArgumentException('invalid_inventory');
                }
                $data = array_combine(self::HEADER, $cells);
                $id = $data['id'];
                if (! preg_match('/^PR[0-9]{3,8}$/D', $id) || ! preg_match('/^[A-Z0-9_-]{1,40}$/D', $data['pr_key'])) {
                    throw new InvalidArgumentException('invalid_identifier');
                }
                $row['id'] = $id;
                if ($data['authorized'] !== 'yes' || $data['verified'] !== 'yes') {
                    throw new InvalidArgumentException('authorization_or_verification_missing');
                }
                if (! in_array($data['quality'], ['Clear', 'Fair', 'Poor'], true) || ! preg_match('/^[1-9]\d*$/D', $data['pages'])
                    || ! in_array($data['extension'], ['pdf', 'png', 'jpg', 'jpeg'], true)) {
                    throw new InvalidArgumentException('invalid_scan_details');
                }
                $row = array_replace($row, array_diff_key($data, array_flip(['pr_key', 'authorized', 'verified'])));
                $scan = "$root/scans/$id.".$data['extension'];
                if (! is_file($scan) || ! is_readable($scan) || ! filesize($scan)) {
                    throw new InvalidArgumentException('missing_scan');
                }
                $hash = hash_file('sha256', $scan);
                if (isset($seen["id$id"]) || isset($seen['key'.$data['pr_key']]) || isset($seen[$hash])) {
                    throw new InvalidArgumentException('duplicate');
                }
                $seen["id$id"] = $seen['key'.$data['pr_key']] = $seen[$hash] = true;
                $ref = $this->read("$root/references/$id.txt", 'reference');
                if (Metrics::normalize($ref) === '') {
                    throw new InvalidArgumentException('empty_reference');
                }
                if ($data['status'] === 'pending') {
                    throw new InvalidArgumentException('pending_no_ocr');
                }
                foreach (['engine', 'version', 'settings', 'extracted_at', 'processing_ms'] as $key) {
                    if (trim($data[$key]) === '') {
                        throw new InvalidArgumentException('missing_run_details');
                    }
                }
                if (! is_numeric($data['processing_ms']) || $data['processing_ms'] < 0 || strtotime($data['extracted_at']) === false
                    || ! in_array($data['status'], ['ok', 'failed'], true)) {
                    throw new InvalidArgumentException('invalid_run_details');
                }
                $failed = $data['status'] === 'failed';
                $out = $failed ? '' : $this->read("$root/outputs/$id.txt", 'output');
                $row += Metrics::compare($ref, $out);
                $row['scored'] = 1;
                $row['result'] = $failed ? 'failed_as_deletions' : (Metrics::normalize($out) === '' ? 'empty_as_deletions' : 'scored');
                $expected = $this->values("$root/expected/$id.json", 'expected');
                $actual = $failed ? [] : $this->values("$root/actual/$id.json", 'actual');
                $outcomes = Metrics::fields($expected, $actual);
                $counts = array_count_values($outcomes) + array_fill_keys(['correct', 'incorrect', 'missing', 'unexpected'], 0);
                $row += $counts;
                $row['eligible'] = count($outcomes) - $counts['unexpected'];
                foreach ($outcomes as $name => $outcome) {
                    $fields[$name][$outcome] = ($fields[$name][$outcome] ?? 0) + 1;
                    $row[$name] = $outcome;
                }
                if (! $row['eligible']) {
                    $row['result'] .= '/no_eligible_fields';
                }
            } catch (InvalidArgumentException|JsonException $e) {
                $row['result'] = (isset($row['scored']) ? $row['result'].'/' : '').($e instanceof JsonException ? 'invalid_json' : $e->getMessage());
            }
            $rows[] = $row + Metrics::rates($row);
            $log[] = $row['id'].' '.$row['result'];
        }
        fclose($stream);
        $overall = $this->pool($rows);
        $summary = ['evaluated_at' => $stamp, 'target' => 50, 'remaining' => max(0, 50 - $overall['scored'])] + $overall;
        $tables = [
            'A. Configuration' => [['mode' => 'Offline import', 'time' => $stamp, 'PHP' => PHP_VERSION, 'Laravel' => app()->version(), 'normalization' => 'NFC, single spaces, case preserved']],
            'B. Documents' => $rows,
            'C. Overall' => [$summary],
        ];
        foreach (['Clear', 'Fair', 'Poor', 'unknown'] as $quality) {
            $tables['D. Scan quality'][] = ['quality' => $quality] + $this->pool(array_filter($rows, fn ($r) => $r['quality'] === $quality));
        }
        foreach (Metrics::FIELDS as $name) {
            $counts = ($fields[$name] ?? []) + array_fill_keys(['correct', 'incorrect', 'missing', 'unexpected'], 0);
            $n = array_sum($counts) - $counts['unexpected'];
            $tables['E. Fields'][] = ['field' => $name, 'eligible' => $n] + $counts + ['accuracy_pct' => $n ? 100 * $counts['correct'] / $n : null];
        }
        $tables['F. Exceptions'] = array_filter($rows, fn ($r) => $r['result'] !== 'scored');
        $report = "# OCR evaluation\n\nOffline scoring of supplied files. No recognition performed by this command. Blank rates are unavailable. Failed and empty runs count as deletions. Missing inputs remain unscored for the affected metric. Verify authorization, provenance and distinct PRs manually.\n";
        foreach ($tables as $title => $records) {
            $report .= "\n## $title\n\n";
            if (! $records) {
                $report .= "No records.\n";

                continue;
            }
            $keys = array_keys(array_merge(...array_values($records)));
            $csv = match ($title[0]) {
                'B' => 'Document_Results','C' => 'Overall_Summary','D' => 'Scan_Quality_Analysis','E' => 'Field_Accuracy',default => null,
            };
            $file = $csv ? fopen("$dir/OCR_$csv.csv", 'wb') : null;
            if ($file) {
                fputcsv($file, $keys, ',', '"', '');
            }
            $report .= '|'.implode('|', $keys)."|\n|".str_repeat('---|', count($keys))."\n";
            foreach ($records as $record) {
                $values = array_map(function ($key) use ($record) {
                    $v = $record[$key] ?? '';

                    return is_string($v) && preg_match('/^\s*[=+@-]/', $v) ? "'".$v : $v;
                }, $keys);
                if ($file) {
                    fputcsv($file, $values, ',', '"', '');
                }
                $report .= '|'.implode('|', str_replace(["\r", "\n", '|'], [' ', ' ', '\|'], $values))."|\n";
            }
            if ($file) {
                fclose($file);
            }
        }
        if (! $rows) {
            File::put("$dir/OCR_Document_Results.csv", "id,quality,result\n");
        }
        File::put("$dir/OCR_Evaluation_Report.md", $report);
        File::put("$dir/OCR_Testing_Log.txt", "$stamp\nInventory rows ".count($rows)."\n".implode("\n", $log)."\n");
        File::copy("$dir/OCR_Testing_Log.txt", "$root/logs/$run.txt");
        $this->line("Scored {$overall['scored']} of ".count($rows)." inventory rows. Target 50. Results in $dir");
        if ($overall['scored'] < 50 || $tables['F. Exceptions']) {
            $this->warn('Incomplete or exceptions recorded. Review the log.');

            return 1;
        }

        return 0;
    }

    private function pool(array $rows): array
    {
        $totals = ['inventory' => count($rows),
            'failed' => count(array_filter($rows, fn ($r) => str_starts_with($r['result'], 'failed_as_deletions'))),
            'empty' => count(array_filter($rows, fn ($r) => str_starts_with($r['result'], 'empty_as_deletions'))),
            'field_documents' => count(array_filter($rows, fn ($r) => ! empty($r['eligible']))),
            'unscored' => count($rows) - array_sum(array_column($rows, 'scored'))];
        foreach (self::TOTALS as $key) {
            $totals[$key] = array_sum(array_column($rows, $key));
        }

        return $totals + Metrics::rates($totals);
    }

    private function read(string $path, string $type): string
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException("missing_$type");
        }
        $text = File::get($path);
        if (! mb_check_encoding($text, 'UTF-8')) {
            throw new InvalidArgumentException("invalid_encoding_$type");
        }

        return preg_replace('/^\xEF\xBB\xBF/', '', $text);
    }

    private function values(string $path, string $type): array
    {
        $json = json_decode($this->read($path, $type), false, 16, JSON_THROW_ON_ERROR);
        if (! is_object($json)) {
            throw new InvalidArgumentException("invalid_$type");
        }

        return (array) $json;
    }
}
