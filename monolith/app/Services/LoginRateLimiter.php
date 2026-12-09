<?php

namespace App\Services;

use App\Models\LoginAttempt;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Rate limit login dual-scope (email dan IP) berbasis tabel database.
 *
 * Email dan IP tidak pernah disimpan sebagai nilai mentah. Setiap kunci
 * di-hash dengan HMAC-SHA256 menggunakan APP_KEY.
 */
class LoginRateLimiter
{
    /**
     * Kembalikan blokir aktif bila email atau IP masih diblokir.
     */
    public function check(string $email, ?string $ip): ?LoginBlock
    {
        $now = CarbonImmutable::now();

        $records = $this->applyScopes(LoginAttempt::query(), $this->scopes($email, $ip))
            ->where('expires_at', '>', $now)
            ->whereNotNull('blocked_until')
            ->where('blocked_until', '>', $now)
            ->get();

        $block = null;

        foreach ($records as $record) {
            $retryAfter = max(
                1,
                (int) ceil($record->blocked_until->getTimestamp() - $now->getTimestamp()),
            );

            if ($block === null || $retryAfter > $block->retryAfterSeconds) {
                $block = new LoginBlock($record->scope, $retryAfter);
            }
        }

        return $block;
    }

    /**
     * Catat satu kegagalan untuk kedua scope.
     *
     * @return int Jumlah kegagalan terbesar di antara scope yang aktif.
     */
    public function recordFailure(string $email, ?string $ip): int
    {
        $scopes = $this->scopes($email, $ip);
        $now = CarbonImmutable::now();

        return DB::transaction(function () use ($scopes, $now): int {
            $highest = 0;

            foreach ($scopes as $scope) {
                $highest = max($highest, $this->recordFailureForScope($scope, $now));
            }

            return $highest;
        });
    }

    /**
     * Hapus state email dan IP setelah login berhasil.
     */
    public function clear(string $email, ?string $ip): void
    {
        $this->applyScopes(LoginAttempt::query(), $this->scopes($email, $ip))->delete();
    }

    /**
     * Hapus state rate limit untuk satu email.
     */
    public function forgetEmail(string $email): int
    {
        return LoginAttempt::query()
            ->where('scope', 'email')
            ->where('key_hash', $this->keyHash(Str::lower(trim($email))))
            ->delete();
    }

    /**
     * Hapus state rate limit untuk satu alamat IP.
     */
    public function forgetIp(string $ip): int
    {
        return LoginAttempt::query()
            ->where('scope', 'ip')
            ->where('key_hash', $this->keyHash(trim($ip)))
            ->delete();
    }

    /**
     * Hapus seluruh state rate limit.
     */
    public function forgetAll(): int
    {
        return LoginAttempt::query()->delete();
    }

    /**
     * Hapus baris yang sudah kedaluwarsa.
     */
    public function cleanupExpired(): int
    {
        return LoginAttempt::query()
            ->where('expires_at', '<', CarbonImmutable::now())
            ->delete();
    }

    /**
     * Hash kunci dengan HMAC-SHA256 agar email/IP mentah tidak tersimpan.
     */
    public function keyHash(string $key): string
    {
        return hash_hmac('sha256', $key, (string) config('app.key'));
    }

    /**
     * Upsert atomik satu baris scope.
     *
     * Insert-or-ignore memastikan baris selalu ada, lalu satu UPDATE dengan
     * ekspresi CASE menaikkan hitungan dan memasang blokir tanpa kehilangan
     * pembaruan saat beberapa percobaan datang bersamaan.
     *
     * @param  array{name: string, key: string, limit: int}  $scope
     */
    private function recordFailureForScope(array $scope, CarbonImmutable $now): int
    {
        $keyHash = $this->keyHash($scope['key']);
        $windowEndsAt = $now->addMinutes($this->windowMinutes());
        $blockedUntil = $now->addMinutes($this->blockMinutes());

        DB::table('login_attempts')->insertOrIgnore([
            'id' => (string) Str::uuid(),
            'scope' => $scope['name'],
            'key_hash' => $keyHash,
            'failures' => 0,
            'first_failure_at' => $now,
            'last_failure_at' => $now,
            'blocked_until' => null,
            'expires_at' => $now->subSecond(),
            'created_at' => $now,
        ]);

        $table = DB::connection()
            ->getQueryGrammar()
            ->wrapTable('login_attempts');

        DB::update(
            "update {$table} set
                failures = case when expires_at <= ? then 1 else failures + 1 end,
                first_failure_at = case when expires_at <= ? then ? else first_failure_at end,
                last_failure_at = ?,
                blocked_until = case
                    when expires_at > ? and (failures + 1) >= ? then ?
                    else blocked_until
                end,
                expires_at = case
                    when expires_at <= ? then ?
                    when expires_at > ? and (failures + 1) >= ? and ? > expires_at then ?
                    else expires_at
                end
            where scope = ? and key_hash = ?",
            [
                $now,
                $now, $now,
                $now,
                $now, $scope['limit'], $blockedUntil,
                $now, $windowEndsAt,
                $now, $scope['limit'], $blockedUntil, $blockedUntil,
                $scope['name'], $keyHash,
            ],
        );

        return (int) DB::table('login_attempts')
            ->where('scope', $scope['name'])
            ->where('key_hash', $keyHash)
            ->value('failures');
    }

    /**
     * Terapkan kondisi scope ke query tanpa mencampur pasangan scope/kunci.
     *
     * @param  list<array{name: string, key: string, limit: int}>  $scopes
     */
    private function applyScopes(Builder $query, array $scopes): Builder
    {
        return $query->where(function (Builder $query) use ($scopes): void {
            foreach ($scopes as $scope) {
                $query->orWhere(function (Builder $query) use ($scope): void {
                    $query->where('scope', $scope['name'])
                        ->where('key_hash', $this->keyHash($scope['key']));
                });
            }
        });
    }

    /**
     * Bangun scope dari konfigurasi dan identitas request.
     *
     * @return list<array{name: string, key: string, limit: int}>
     */
    private function scopes(string $email, ?string $ip): array
    {
        $scopes = [[
            'name' => 'email',
            'key' => Str::lower(trim($email)),
            'limit' => max(1, (int) config('login.max_failures_email', 5)),
        ]];

        if ($ip !== null && trim($ip) !== '') {
            $scopes[] = [
                'name' => 'ip',
                'key' => trim($ip),
                'limit' => max(1, (int) config('login.max_failures_ip', 20)),
            ];
        }

        return $scopes;
    }

    private function windowMinutes(): int
    {
        return max(1, (int) config('login.window_minutes', 15));
    }

    private function blockMinutes(): int
    {
        return max(1, (int) config('login.block_minutes', 15));
    }
}
