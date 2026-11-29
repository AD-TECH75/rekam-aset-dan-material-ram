<?php

namespace App\Exports\Concerns;

trait NeutralizesFormulas
{
    /**
     * Mencegah CSV/formula injection: sel teks yang diawali = + - @ (atau tab / CR)
     * diberi awalan apostrof agar tidak dijalankan sebagai rumus oleh Excel.
     */
    protected function safe(?string $value): string
    {
        $value ??= '';

        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
