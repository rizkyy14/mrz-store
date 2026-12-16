<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ListingInquiry extends Model
{
    protected $fillable = [
        'listing_id',
        'seller_id',
        'buyer_id',
        'buyer_whatsapp',
        'status',
    ];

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