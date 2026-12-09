<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasUuids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'size',
        'color',
        'description',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function productionOrderItems(): HasMany
    {
        return $this->hasMany(ProductionOrderItem::class, 'product_id');
    }
}
