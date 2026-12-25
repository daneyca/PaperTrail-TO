<?php

namespace App\Services\Research;

use InvalidArgumentException;
use Normalizer;

final class OcrMetrics
{
    public const FIELDS = ['document_number', 'document_date', 'office', 'total_amount', 'purpose_or_title',
        'fiscal_year', 'supplier', 'procurement_mode', 'source_document_number'];

    public static function normalize(string $text): string
    {
        $n = Normalizer::normalize($text, Normalizer::FORM_C);
        if ($n === false) {
            throw new InvalidArgumentException('Invalid Unicode');
        }

        return trim(preg_replace('/\s+/u', ' ', $n), ' ');
    }

    public static function compare(string $reference, string $output): array
    {
        $a = self::normalize($reference);
        $b = self::normalize($output);
        if ($a === '') {
            throw new InvalidArgumentException('Empty reference');
        }

        return self::distance(mb_str_split($a, 1, 'UTF-8'), mb_str_split($b, 1, 'UTF-8'), 'char')
            + self::distance(explode(' ', $a), $b === '' ? [] : explode(' ', $b), 'word');
    }

    // One row of minimum costs and the edit counts for each chosen path.
    private static function distance(array $a, array $b, string $key): array
    {
        $row = [];
        for ($j = 0; $j <= count($b); $j++) {
            $row[] = [$j, 0, 0, $j];
        }
        foreach ($a as $i => $token) {
            $diag = $row[0];
            $row[0] = [$i + 1, 0, $i + 1, 0];
            foreach ($b as $j => $other) {
                $up = $row[$j + 1];
                $left = $row[$j];
                if ($token === $other) {
                    $best = $diag;
                } else {
                    $best = $diag;
                    $op = 1;
                    if ($up[0] < $best[0]) {
                        $best = $up;
                        $op = 2;
                    }
                    if ($left[0] < $best[0]) {
                        $best = $left;
                        $op = 3;
                    }
                    $best[0]++;
                    $best[$op]++;
                }
                $row[$j + 1] = $best;
                $diag = $up;
            }
        }

        return array_combine(["{$key}_errors", "{$key}_sub", "{$key}_del", "{$key}_ins", "{$key}_reference"],
            [...end($row), count($a)]);
    }

    public static function rates(array $counts): array
    {
        $rate = static fn ($x, $n) => empty($counts[$n]) ? null : 100 * $counts[$x] / $counts[$n];
        $cer = $rate('char_errors', 'char_reference');

        return ['cer_pct' => $cer, 'wer_pct' => $rate('word_errors', 'word_reference'),
            'character_accuracy_pct' => $cer === null ? null : 100 - $cer,
            'field_accuracy_pct' => $rate('correct', 'eligible')];
    }

    public static function fields(array $expected, array $actual): array
    {
        foreach ([$expected, $actual] as $values) {
            foreach ($values as $key => $value) {
                if (! in_array($key, self::FIELDS, true) || (! is_string($value) && $value !== null)) {
                    throw new InvalidArgumentException('Invalid field');
                }
            }
        }
        $result = [];
        foreach (self::FIELDS as $key) {
            $a = self::normalize($expected[$key] ?? '');
            $b = self::normalize($actual[$key] ?? '');
            if ($a !== '' || $b !== '') {
                $result[$key] = $a === '' ? 'unexpected' : ($b === '' ? 'missing' : ($a === $b ? 'correct' : 'incorrect'));
            }
        }

        return $result;
    }
}
