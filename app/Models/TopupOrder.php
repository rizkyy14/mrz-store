<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TopupOrder extends Model
{
    protected $fillable = [
        'trx_code',
        'user_id',
        'product_id',
        'target_user_id',
        'target_server',
        'customer_whatsapp',
        'payment_method',
        'payment_proof_url',
        'total_paid',
        'profit',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'total_paid' => 'decimal:2',
            'profit' => 'decimal:2',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(TopupProduct::class, 'product_id');
    }
}