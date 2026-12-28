<?php

namespace App\Services;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Validation\ValidationException;

final class AbstractPriceComparison
{
    // Preserve the template and committee markup while replacing browser-supplied totals.
    public function applyToForm(array $data): array
    {
        $result = $this->calculate($data['items'], $data, $data['terms'] ?? []);
        if (filled($data['document_html'] ?? null)) {
            $result['document_html'] = preg_replace_callback(
                '/(<td\b[^>]*\bdata-field="(supplier_[1-5]_total|lowest_total_amount)"[^>]*>).*?(<\/td>)/is',
                function (array $match) use ($result) {
                    $amount = $match[2] === 'lowest_total_amount'
                        ? $result['lowest_total_amount'] : $result['suppliers'][$match[2]];

                    return $match[1].($amount === null ? '' : number_format((float) $amount, 2)).$match[3];
                },
                $data['document_html']
            );
        }

        return array_replace($data, $result);
    }

    // Each column represents an offer for the entire lot. Prices are per unit.
    public function calculate(array $items, array $names, array $terms): array
    {
        $offers = [];
        $suppliers = [];
        $seen = [];
        foreach (range(1, 5) as $i) {
            $name = trim((string) ($names["supplier_{$i}_name"] ?? ''));
            $key = mb_strtolower(preg_replace('/\s+/u', ' ', $name));
            if ($name !== '' && isset($seen[$key])) {
                $this->invalid("Supplier $i duplicates another supplier. Use distinct names.");
            }
            $seen[$key] = true;
            $discount = $this->decimal($terms[$i]['discount'] ?? null, "Supplier $i discount") ?? BigDecimal::zero();
            $assessment = $terms[$i]['assessment'] ?? 'pending';
            if ($discount->isGreaterThanOrEqualTo(100) || ! in_array($assessment, ['pending', 'responsive', 'non-responsive'], true)) {
                $this->invalid("Check supplier $i assessment and enter a discount from 0 to 99.99%.");
            }
            $reference = trim((string) ($terms[$i]['reference'] ?? ''));
            if ($assessment !== 'pending' && ($reference === '' || $name === '')) {
                $this->invalid("Enter supplier $i name and the BAC evaluation reference, or leave the review pending.");
            }
            $offers[$i] = [
                'name' => $name, 'gross' => '0.00', 'discount' => (string) $discount,
                'assessment' => $assessment, 'reference' => $reference,
                'complete' => $name !== '' && count($items) > 0,
                'net' => null, 'rank' => null, 'tie' => false,
            ];
        }

        foreach ($items as $index => &$item) {
            $row = $index + 1;
            $quantity = $this->decimal($item['quantity'] ?? null, "Row $row quantity");
            $item['quantity'] = $quantity?->__toString();
            $lowest = null;
            foreach ($offers as $i => &$offer) {
                $column = "supplier_{$i}_amount";
                $price = $this->decimal($item[$column] ?? null, "Row $row supplier $i price");
                $item[$column] = $price?->__toString();
                if (! $quantity?->isPositive() || ! $price?->isPositive() || blank($item['name_of_goods_services'] ?? null)) {
                    $offer['complete'] = false;

                    continue;
                }
                $line = $quantity->multipliedBy($price)->toScale(2, RoundingMode::HALF_UP);
                $gross = $line->plus($offer['gross']);
                if ($gross->isGreaterThan('999999999999.99')) {
                    $this->invalid("Supplier $i total exceeds the Abstract amount limit.");
                }
                $offer['gross'] = (string) $gross;
                if ($offer['name'] !== '' && ($lowest === null || $line->isLessThan($lowest))) {
                    $lowest = $line;
                }
            }
            unset($offer);
            $item['total_lowest_price'] = $lowest?->__toString();
        }
        unset($item);

        $prices = [];
        foreach ($offers as $i => &$offer) {
            $suppliers["supplier_{$i}_name"] = $offer['name'];
            if ($offer['complete']) {
                $gross = BigDecimal::of($offer['gross']);
                $deduction = $gross->multipliedBy($offer['discount'])->dividedBy(100, 2, RoundingMode::HALF_UP);
                $net = $gross->minus($deduction);
                if ($net->isPositive()) {
                    $offer['net'] = (string) $net;
                    $prices[$i] = $net->getUnscaledValue()->toInt();
                } else {
                    $offer['complete'] = false;
                }
            }
            $suppliers["supplier_{$i}_total"] = $offer['net'];
        }
        unset($offer);

        $best = [];
        $eligible = null;
        asort($prices, SORT_NUMERIC);
        foreach ($prices as $i => $price) {
            $offers[$i]['rank'] = 1 + count(array_filter($prices, fn ($p) => $p < $price));
            $offers[$i]['tie'] = count(array_keys($prices, $price, true)) > 1;
            if ($offers[$i]['assessment'] === 'non-responsive') {
                continue;
            }
            $eligible ??= $price;
            if ($price === $eligible) {
                $best[] = $i;
            }
        }
        $candidate = count($best) === 1 && $offers[$best[0]]['assessment'] === 'responsive' ? $best[0] : null;
        $suppliers['comparison'] = ['offers' => $offers, 'candidate' => $candidate];

        return [
            'items' => $items, 'suppliers' => $suppliers,
            'lowest_supplier_name' => $candidate ? $offers[$candidate]['name'] : null,
            'lowest_total_amount' => $candidate ? $offers[$candidate]['net'] : null,
        ];
    }

    private function decimal(mixed $value, string $label): ?BigDecimal
    {
        if (blank($value)) {
            return null;
        }
        $text = trim((string) $value);
        if (! preg_match('/^(?:\d{1,12}|\d{1,3}(?:,\d{3}){1,3})(?:\.\d{1,2})?$/D', $text)) {
            $this->invalid("$label must be a non-negative number with up to two decimal places.");
        }

        return BigDecimal::of(str_replace(',', '', $text))->toScale(2);
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['comparison' => $message]);
    }
}
