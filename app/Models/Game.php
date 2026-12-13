<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Game extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'category',
        'requires_server',
        'server_label',
        'icon_url',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'requires_server' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function accountListings()
    {
        return $this->hasMany(AccountListing::class);
    }

    public function topupProducts()
    {
        return $this->hasMany(TopupProduct::class);
    }
}