<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountListing extends Model
{
    protected $fillable = [
        'seller_id',
        'game_id',
        'code',
        'title',
        'description',
        'login_method',
        'price',
        'specs',
        'screenshots',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'specs' => 'array',
            'screenshots' => 'array',
        ];
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function game()
    {
        return $this->belongsTo(Game::class);
    }

    public function escrow()
    {
        return $this->hasOne(EscrowTransaction::class, 'listing_id');
    }
}