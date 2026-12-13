<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EscrowTransaction extends Model
{
    protected $fillable = [
    'trx_code',
    'invite_token',
    'listing_id',
    'seller_id',
    'buyer_id',
    'custom_title',
    'custom_notes',
    'amount',
    'admin_fee',
    'total_paid',
    'payment_proof_url',
    'credentials_data',
    'dispute_reason',
    'dispute_proof_url',
    'refund_bank_info',
    'refund_proof_url',
    'paid_at',
    'verified_by',
    'handover_at',
    'cooling_ends_at',
    'completed_at',
    'status',
];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'admin_fee' => 'decimal:2',
            'total_paid' => 'decimal:2',
            'credentials_data' => 'encrypted',
            'paid_at' => 'datetime',
            'handover_at' => 'datetime',
            'cooling_ends_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public static function calculateAdminFee(float $amount): float
    {
        if ($amount < 100000) {
            return 5000;
        }
        if ($amount <= 1000000) {
            return round($amount * 0.03);
        }
        return round($amount * 0.02);
    }

    public function getItemTitleAttribute(): string
    {
        return $this->listing ? $this->listing->title : ($this->custom_title ?? 'Transaksi Rekber Privat');
    }

    public function listing()
    {
        return $this->belongsTo(AccountListing::class, 'listing_id');
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }
}