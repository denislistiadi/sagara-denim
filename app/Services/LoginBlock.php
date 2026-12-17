<?php

namespace App\Services;

/**
 * Blokir login aktif yang harus dikembalikan sebagai HTTP 429.
 */
final class LoginBlock
{
    public function __construct(
        public readonly string $scope,
        public readonly int $retryAfterSeconds,
    ) {}
}
