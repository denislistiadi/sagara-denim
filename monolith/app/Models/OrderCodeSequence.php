<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderCodeSequence extends Model
{
    public const CREATED_AT = null;

    /**
     * Primary key berupa periode YYMM (WIB).
     *
     * @var string
     */
    protected $primaryKey = 'period';

    /**
     * @var string
     */
    protected $keyType = 'string';

    /**
     * @var bool
     */
    public $incrementing = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'period',
        'last_number',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_number' => 'integer',
            'updated_at' => 'datetime',
        ];
    }
}
