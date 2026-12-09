<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Verifikasi kredensial login.
 */
class AuthService
{
    /**
     * Cari pengguna aktif dan verifikasi kata sandinya.
     *
     * Pencarian email tidak membedakan huruf besar/kecil. Bila pengguna tidak
     * ditemukan, verifikasi dummy tetap dijalankan agar waktu respons relatif
     * seragam dan akun terdaftar tidak mudah ditebak.
     */
    public function verifyCredentials(string $email, string $password): ?User
    {
        $normalized = Str::lower(trim($email));

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$normalized])
            ->first();

        if ($user === null) {
            $this->verifyDummyPassword($password);

            return null;
        }

        if (! Hash::check($password, $user->password)) {
            return null;
        }

        return $user->is_active ? $user : null;
    }

    private function verifyDummyPassword(string $password): void
    {
        static $dummyHash = null;

        $dummyHash ??= Hash::make('kata-sandi-palsu-untuk-timing');

        Hash::check($password, $dummyHash);
    }
}
