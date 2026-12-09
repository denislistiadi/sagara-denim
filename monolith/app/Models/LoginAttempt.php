<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class LoginAttempt extends Model
{
    use HasUuids;

    /**
     * Tabel state operasional rate limit login.
     *
     * @var string
     */
    protected $table = 'login_attempts';

    /**
     * Model ini hanya menyimpan waktu pembuatan, bukan waktu pembaruan.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'scope',
        'key_hash',
        'failures',
        'first_failure_at',
        'last_failure_at',
        'blocked_until',
        'expires_at',
        'created_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'failures' => 'integer',
            'first_failure_at' => 'datetime',
            'last_failure_at' => 'datetime',
            'blocked_until' => 'datetime',
            'expires_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
