<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'email',
        'name',
        'password',
        'role',
        'is_active',
        'remember_token',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * Apakah pengguna memiliki salah satu peran yang diberikan.
     */
    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * Perintah produksi yang menjadikan pengguna sebagai PIC.
     */
    public function picProductionOrders(): HasMany
    {
        return $this->hasMany(ProductionOrder::class, 'pic_id');
    }

    /**
     * Perintah produksi yang dibuat oleh pengguna.
     */
    public function createdProductionOrders(): HasMany
    {
        return $this->hasMany(ProductionOrder::class, 'created_by_id');
    }

    /**
     * Riwayat perubahan status yang dilakukan pengguna.
     */
    public function orderStatusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'changed_by_id');
    }

    /**
     * Log produksi yang dicatat pengguna.
     */
    public function productionLogs(): HasMany
    {
        return $this->hasMany(ProductionLog::class, 'created_by_id');
    }

    /**
     * Mutasi stok yang dicatat pengguna.
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'created_by_id');
    }
}
