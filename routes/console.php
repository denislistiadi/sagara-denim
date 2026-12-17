<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Pembersihan data kedaluwarsa
|--------------------------------------------------------------------------
|
| Shared hosting tidak menjalankan worker permanen. Cron cPanel memanggil
| `artisan schedule:run` setiap menit, lalu tugas harian ini membersihkan
| sesi, cache, cache lock, token reset sandi, dan percobaan login yang sudah
| kedaluwarsa agar tabel database tidak terus membesar.
|
*/
Schedule::call(function (): void {
    $now = now();

    DB::table('sessions')
        ->where('last_activity', '<', $now->copy()->subMinutes((int) config('session.lifetime', 120))->getTimestamp())
        ->delete();

    DB::table('cache')
        ->where('expiration', '<', $now->getTimestamp())
        ->delete();

    DB::table('cache_locks')
        ->where('expiration', '<', $now->getTimestamp())
        ->delete();

    DB::table('password_reset_tokens')
        ->where('created_at', '<', $now->copy()->subMinutes((int) config('auth.passwords.users.expire', 60)))
        ->delete();

    DB::table('login_attempts')
        ->where('expires_at', '<', $now)
        ->delete();
})->dailyAt('03:00')->name('prune-expired-data');
