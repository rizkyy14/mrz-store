<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TopupProduct extends Model
{
    protected $fillable = [
        'game_id',
        'sku_code',
        'name',
        'base_price',
        'selling_price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function game()
    {
        return $this->belongsTo(Game::class);
    }
}