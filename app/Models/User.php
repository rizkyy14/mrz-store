<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'phone',
        'password',
        'role',
        'balance',
        'bank_name',
        'account_number',
        'account_holder',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'balance' => 'decimal:2',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function listings()
    {
        return $this->hasMany(AccountListing::class, 'seller_id');
    }

    public function salesEscrows()
    {
        return $this->hasMany(EscrowTransaction::class, 'seller_id');
    }

    public function purchaseEscrows()
    {
        return $this->hasMany(EscrowTransaction::class, 'buyer_id');
    }

    public function topupOrders()
    {
        return $this->hasMany(TopupOrder::class);
    }

    public function withdrawals()
    {
        return $this->hasMany(Withdrawal::class);
    }
}