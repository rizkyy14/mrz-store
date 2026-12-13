<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Listing extends Model
{
    protected $table = 'account_listings';

    protected $fillable = [
        'game_id',
        'seller_id',
        'code',
        'title',
        'price',
        'description',
        'screenshots',
        'status',
    ];

    protected $casts = [
        'screenshots' => 'array',
    ];

    public function game()
    {
        return $this->belongsTo(Game::class);
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }
}