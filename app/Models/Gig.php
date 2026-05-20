<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gig extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'draft_id',
        'category_id',
        'subcategory_id',
        'title',
        'tags',
        'description',
        'requirement',
        'status'
    ];

    protected $casts = [
        'tags' => 'array',
        'requirement' => 'array',
    ];

    protected $appends = [
        'rating',
        'rating_count',
        'is_rated',
        'orders_in_queue',
        'profile_orders_in_queue'
    ];

    // ✅ Relationships
    public function packages()
    {
        return $this->hasMany(Gigpackage::class, 'gig_id', 'id');
    }

    public function faqs()
    {
        return $this->hasMany(Gigfaq::class, 'gig_id', 'id');
    }

    public function media()
    {
        return $this->hasOne(Giggallery::class, 'gig_id', 'id');
    }

    public function seller()
    {
        return $this->belongsTo(Users::class, 'user_id', 'id');
    }

    public function ratings()
    {
        return $this->hasMany(Rating::class, 'gig_id', 'id');
    }

    public function latestRating()
    {
        return $this->hasOne(Rating::class, 'gig_id', 'id')->latest();
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    public function subcategory()
    {
        return $this->belongsTo(SubCategory::class, 'subcategory_id', 'id');
    }
    public function orders()
    {
        return $this->hasMany(Order::class, 'gig_id', 'id');
    }

    public function getRatingAttribute()
    {
        return $this->ratings()->avg('ratings') ?? 0;
    }

    public function getRatingCountAttribute()
    {
        return $this->ratings()->count();
    }

    public function getIsRatedAttribute()
    {
        return $this->ratings()->where('user_id', auth()->id())->exists();
    }

    public function faq()
    {
        return $this->hasOne(Gigfaq::class, 'gig_id', 'id');
    }

public function deliveries()
{
    return $this->hasMany(Order::class, 'gig_id');
    // or Delivery::class if you have a Delivery model
}

public function lastDelivery()
{
    return $this->hasOne(Order::class, 'gig_id')->latestOfMany();
}


public function draft()
{
    return $this->belongsTo(DraftGig::class, 'draft_id');
}

public function getOrdersInQueueAttribute()
{
    return $this->orders()
        ->whereNotIn('status', ['completed', 'cancelled'])
        ->count();
}

public function getProfileOrdersInQueueAttribute()
{
    return \App\Models\Order::where(function ($query) {
        $query->where('seller_id', $this->user_id)
              ->orWhere('bd_id', $this->user_id);
    })
    ->whereNotIn('status', ['completed', 'cancelled'])
    ->count();
}

}
