<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Offer extends Model
{
    use HasFactory;

        const STATUS_PENDING_ACCEPTANCE = 'pending_acceptance';
    const STATUS_ACTIVE = 'active';
    const STATUS_EXPERT_ASSIGNED = 'expert_assigned';
    const STATUS_PROJECT_STARTED = 'project_started';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_SUBMITTED_TO_BD = 'submitted_to_bd';
    const STATUS_DELIVERED = 'delivered';
    const STATUS_COMPLETED = 'completed';
    const STATUS_DISPUTED = 'disputed';
    const STATUS_CANCELLED = 'cancelled';




    protected $fillable = [
    'user_id',
    'order_id',
        'expert_id',
    'seller_id',
    'status',
    'buyer_id',
    'gig_id',
    'description',
    'price',
    'date',
    'buyer_request_id'
    ];

    public function offers()
    {
        return $this->hasOne(Users::class, "id", 'user_id');
    }
    public function gig()
    {
        return $this->hasOne(Gig::class, "id", 'gig_id');
    }
    public function buyer()
    {
        return $this->hasOne(Users::class, "id", 'buyer_id');
    }

     public function expert()
    {
        return $this->hasOne(Users::class, "id", 'seller_id');
    }
  public function order()
    {
        return $this->hasOne(Order::class, "id", 'order_id');
    }

    public function business()
    {
        return $this->hasOne(Users::class, "id", 'user_id');
    }



    // Add to your Offer model
public function scopeActive($query)
{
    return $query->where('status', 'pending')
                ->where('created_at', '>=', now()->subDays(7)); // 7-day expiry
}

// Add cleanup command
public function expireOldOffers()
{
    Offer::where('status', 'pending')
         ->where('created_at', '<', now()->subDays(7))
         ->update(['status' => 'expired']);
}




public function buyerrequest() {
    return $this->belongsTo(BuyerRequest::class, 'buyer_request_id');
}




}
