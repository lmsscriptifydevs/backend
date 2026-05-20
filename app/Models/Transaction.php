<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'order_id',
        'type',
        'amount',
        'description',
    ];

    /**
     * Transaction belongs to a User
     */
    public function user()
    {
        return $this->belongsTo(Users::class);
    }

    /**
     * Transaction belongs to an Order
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
