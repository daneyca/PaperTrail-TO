<?php

namespace App\Services;

use App\Models\BacResolution;
use App\Models\ProcurementDocument;

class PaperSerial
{
    public function serial(ProcurementDocument|BacResolution $record): string
    {
        $type = $record instanceof BacResolution ? 'BAC' : 'PR';
        $value = implode('|', [$type, $record->id, $record->displayNumber(), $record->updated_at?->format('YmdHis')]);

        return strtoupper(substr(hash_hmac('sha256', 'PaperTrail-paper-v1|'.$value, config('app.key')), 0, 20));
    }

    public function bars(string $serial): string
    {
        // Code 39 alphabet subset for hexadecimal serials, with start and stop.
        $patterns = array_combine(str_split('0123456789ABCDEF*'), [0x034, 0x121, 0x061, 0x160, 0x031, 0x130, 0x070, 0x025, 0x124, 0x064, 0x109, 0x049, 0x148, 0x019, 0x118, 0x058, 0x094]);
        $x = 12;
        $path = '';
        foreach (str_split('*'.$serial.'*') as $char) {
            for ($i = 0; $i < 9; $i++) {
                $width = $patterns[$char] & (256 >> $i) ? 2 : 1;
                if ($i % 2 === 0) {
                    $path .= "M{$x} 0h{$width}v30h-{$width}Z";
                }
                $x += $width;
            }
            $x++;
        }

        return $path;
    }

    public function verify(string $type, int $id, string $serial)
    {
        $record = $type === 'bac' ? BacResolution::find($id) : ProcurementDocument::whereIn('document_type', ['PR', 'Purchase Request'])->find($id);
        abort_unless($record && hash_equals($this->serial($record), $serial), 404, 'Unknown or outdated paper code.');

        return response()->view('partials.paper-verification', compact('type', 'record', 'serial'))->header('Cache-Control', 'no-store');
    }
}
