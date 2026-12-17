<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Pelanggaran aturan bisnis perintah produksi dan workflow.
 *
 * Controller mengubahnya menjadi respons JSON (404/403/409/422) untuk
 * permintaan API, atau error validasi yang rapi untuk halaman Inertia.
 */
class ProductionOrderRuleException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status = 422,
        public readonly string $field = 'order',
    ) {
        parent::__construct($message);
    }
}
