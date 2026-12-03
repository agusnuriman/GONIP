<?php

namespace App\Services;

/**
 * Hasil impor CSV soal. Atomic: imported 0 berarti tidak ada satu baris pun yang masuk.
 */
class ImportReport
{
    /** @param array<int,string> $errors */
    public function __construct(
        public int $imported = 0,
        public array $errors = [],
    ) {}
}
