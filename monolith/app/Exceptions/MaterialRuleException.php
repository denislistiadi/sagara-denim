<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Pelanggaran aturan bisnis bahan dan mutasi stok.
 *
 * Controller mengubahnya menjadi respons JSON (409/422/403) untuk permintaan
 * API, atau error validasi yang rapi untuk halaman Inertia.
 */
class MaterialRuleException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status = 422,
        public readonly string $field = 'material',
    ) {
        parent::__construct($message);
    }
}
