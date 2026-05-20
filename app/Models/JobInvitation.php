<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Users;
use App\Models\BuyerRequest;
use App\Models\Offer;
use App\Models\Order;

class JobInvitation extends Model
{
    use HasFactory;

    protected $fillable = [
        'buyer_request_id',
        'client_id',
        'expert_id',
        'offer_id',
        'bd_id',
        'order_id',
        'status',
    ];

    // Define the relationship with BuyerRequest model
    public function buyerRequest()
    {
        return $this->belongsTo(BuyerRequest::class);
    }

    // Define the relationship with User model (Client)
    public function client()
    {
        return $this->belongsTo(Users::class, 'client_id');
    }

    // Define the relationship with User model (Expert)
    public function expert()
    {
        return $this->belongsTo(Users::class, 'expert_id');
    }

    // Define the relationship with Offer model
    public function offer()
    {
        return $this->belongsTo(Offer::class, 'offer_id');
    }

    // Define the relationship with Order model
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function bd()
    {
        return $this->belongsTo(Users::class, 'bd_id');
    }
}
