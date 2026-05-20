<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bid extends Model
{
    // Specify the table if not following Laravel naming convention (optional)
    protected $table = 'bids';

    // Attributes that are mass assignable
    protected $fillable = [
        'user_id',   // ID of the user earning or spending bids
        'type',      // 'earn' or 'spend'
        'amount',    // Number of bids earned or spent
        'reason',    // Reason for the bid change, e.g., 'signup_bonus', 'offer_submission', 'bid_purchase'
     'payment_method' ,
        'status',
        'receipt_path',
        'paid_amount',
    ];

    /**
     * Relationship: A bid belongs to a user.
     */
    public function user()
    {
        return $this->belongsTo(Users::class, 'user_id');
    }
}
