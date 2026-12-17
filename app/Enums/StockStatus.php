<?php

namespace App\Enums;

use ValueError;

enum StockStatus: string
{
    case Habis = 'habis';
    case Kritis = 'kritis';
    case Menipis = 'menipis';
    case Aman = 'aman';

    /**
     * Tentukan status stok dari kuantitas dan batas minimum.
     *
     * Aturan ini sama dengan `stock_status` di backend:
     * - habis: stok <= 0
     * - kritis: stok <= 50% batas minimum
     * - menipis: stok di bawah batas minimum
     * - aman: stok >= batas minimum
     */
    public static function fromStock(int|float|string $stockQty, int|float|string $minimumStock): self
    {
        $stock = (float) $stockQty;
        $minimum = (float) $minimumStock;

        if ($stock <= 0) {
            return self::Habis;
        }

        if ($minimum > 0 && $stock <= $minimum * 0.5) {
            return self::Kritis;
        }

        if ($stock < $minimum) {
            return self::Menipis;
        }

        return self::Aman;
    }

    /**
     * Ambil status berdasarkan nilai string yang tersimpan.
     */
    public static function fromValue(string $value): self
    {
        return self::tryFrom($value) ?? throw new ValueError("Status stok tidak dikenal: {$value}");
    }
}
