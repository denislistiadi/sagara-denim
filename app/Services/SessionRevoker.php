<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Pencabutan sesi database milik pengguna.
 */
class SessionRevoker
{
    /**
     * Hapus seluruh baris sesi milik user_id tertentu.
     *
     * @return int Jumlah sesi yang dihapus.
     */
    public function revokeForUser(string $userId): int
    {
        return (int) DB::table((string) config('session.table', 'sessions'))
            ->where('user_id', $userId)
            ->delete();
    }
}
