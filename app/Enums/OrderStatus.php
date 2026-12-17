<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Menunggu = 'menunggu';
    case Cutting = 'cutting';
    case Jahit = 'jahit';
    case Finishing = 'finishing';
    case Qc = 'qc';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    /**
     * Apakah status ini sudah final dan tidak dapat diubah lagi.
     */
    public function isTerminal(): bool
    {
        return in_array($this, [self::Selesai, self::Dibatalkan], true);
    }

    /**
     * Tahap produksi aktif yang dapat dicatat lognya.
     *
     * Menunggu bukan tahap produksi, sedangkan selesai dan dibatalkan adalah
     * status terminal.
     *
     * @return array<int, self>
     */
    public static function activeStages(): array
    {
        return [
            self::Cutting,
            self::Jahit,
            self::Finishing,
            self::Qc,
        ];
    }
}
