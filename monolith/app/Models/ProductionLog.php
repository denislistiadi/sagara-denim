<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionLog extends Model
{
    use HasUuids;

    /**
     * Log produksi bersifat append-only tanpa kolom updated_at.
     *
     * @var string|null
     */
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'production_order_id',
        'stage',
        'log_date',
        'output_qty',
        'reject_qty',
        'scrap_qty',
        'notes',
        'created_by_id',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stage' => OrderStatus::class,
            'log_date' => 'date:Y-m-d',
            'output_qty' => 'integer',
            'reject_qty' => 'integer',
            'scrap_qty' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(ProductionOrder::class, 'production_order_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }
}
