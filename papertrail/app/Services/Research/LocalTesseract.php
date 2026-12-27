<?php

namespace App\Services\Research;

use RuntimeException;
use Symfony\Component\Process\Process;

final class LocalTesseract
{
    public function version(): string
    {
        $binary = $this->binary();
        if (! $binary) {
            throw new RuntimeException('Tesseract is not installed or OCR_TESSERACT_PATH is not configured.');
        }
        $process = new Process([$binary, '--version']);
        $process->setTimeout(10);
        $process->run();
        if (! $process->isSuccessful()) {
            throw new RuntimeException('Tesseract could not report its version.');
        }

        return trim(strtok($process->getOutput(), "\r\n"));
    }

    public function recognize(string $imagePath): array
    {
        $version = $this->version();
        $extension = strtolower(pathinfo($imagePath, PATHINFO_EXTENSION));
        if (! in_array($extension, ['png', 'jpg', 'jpeg'], true)) {
            throw new RuntimeException('Local OCR currently supports PNG, JPG, and JPEG images.');
        }
        $process = new Process([$this->binary(), $imagePath, 'stdout', '-l', 'eng', '--psm', '6']);
        $process->setTimeout(90);
        $process->run();
        if (! $process->isSuccessful()) {
            throw new RuntimeException('Tesseract failed: '.trim($process->getErrorOutput()));
        }
        if (strlen($process->getOutput()) > 512000) {
            throw new RuntimeException('OCR output exceeded the 512 KB research limit.');
        }

        return ['version' => $version, 'text' => $process->getOutput()];
    }

    private function binary(): ?string
    {
        $configured = env('OCR_TESSERACT_PATH');
        if ($configured) {
            return is_file($configured) && is_executable($configured) ? $configured : null;
        }
        $paths = PHP_OS_FAMILY === 'Windows'
            ? ['C:\\Program Files\\Tesseract-OCR\\tesseract.exe']
            : ['/usr/bin/tesseract', '/usr/local/bin/tesseract'];
        foreach ($paths as $path) {
            if (is_file($path) && is_executable($path)) {
                return $path;
            }
        }

        return null;
    }
}
