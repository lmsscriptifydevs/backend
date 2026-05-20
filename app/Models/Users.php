<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Notifications\Notifiable;

class Users extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'fname',
        'lname',
        'role',
        'email',
        'level',
        'phone_verify',
        'password',
        'phone',
        'country',
        'city',
        'state',
        'postalCode',
        'image',
        'device_token',
        'agree_with_terms',
        'wallet_balance',
        'reffered_by',
        'referral_code',   // Unique referral code for sharing
        'total_bids',      // Current bid balance
        'referral_earning', // Track referral earnings
        'google_id',       // Google Login Support
        'google_image',
        'last_seen'
    ];

    protected $table = 'users';

    protected $appends = [
        'orders_in_queue'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_banned' => 'boolean',
        'last_seen' => 'datetime',
    ];

    // ==========================================
    // SMART IMAGE URL GENERATOR
    // ==========================================
    public function getImageAttribute()
    {
        $image = $this->attributes['image'] ?? null;

        if (empty($image)) {
            return asset('user.png');
        }

        if (Str::startsWith($image, 'http')) {
            return $image;
        }

        if (Str::startsWith($image, 'uploads/')) {
            return asset($image);
        }

        return asset('uploads/user/' . $image);
    }

    // ==========================================
    // USER CORE RELATIONSHIPS
    // ==========================================
    public function skills()
    {
        return $this->hasMany(Skill::class, "user_id", 'id');
    }

    public function gigs()
    {
        return $this->hasMany(Gig::class, 'user_id', 'id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'seller_id', 'id');
    }

    public function sellerOrders() 
    {
        return $this->hasMany(Order::class, 'seller_id', 'id');
    }

    public function clientOrders() 
    {
        return $this->hasMany(Order::class, 'client_id', 'id');
    }

    public function ratingsReceived()
    {
        return $this->hasMany(Rating::class, 'seller_id', 'id');
    }

    // ==========================================
    // REFERRALS & BIDS RELATIONSHIPS
    // ==========================================
    
    // Returns the user who referred this user (if any)
    public function referrer()
    {
        return $this->belongsTo(Users::class, 'reffered_by');
    }

    // Returns all users that this user has referred
    public function referrals()
    {
        return $this->hasMany(Users::class, 'reffered_by');
    }

    // Returns all bid transactions associated with the user
    public function bids()
    {
        return $this->hasMany(Bid::class, 'user_id', 'id');
    }

    // ==========================================
    // LEVEL SYSTEM LOGIC
    // ==========================================
    public function evaluateLevel()
    {
        // Calculate total valid orders in last 6 months
        $orders = $this->sellerOrders()
            ->where('created_at', '>=', Carbon::now()->subMonths(6))
            ->count();

        // Calculate total income
        $income = $this->sellerOrders()->sum('price');
        
        // Calculate average rating (Null safe)
        $rating = $this->ratingsReceived()->avg('ratings') ?? 0;

        // Level Up Logic
        if ($orders >= 100 && $income >= 1000 && $rating >= 4) {
            $this->update(['level' => 'Top Rated']);
        } elseif ($orders >= 20 && $income >= 200 && $rating >= 4) {
            $this->update(['level' => 'Level 3']);
        } elseif ($orders >= 10 && $income >= 100 && $rating >= 4) {
            $this->update(['level' => 'Level 2']);
        } elseif ($orders >= 5 && $income >= 25 && $rating >= 4) {
            $this->update(['level' => 'Level 1']);
        } else {
            $this->update(['level' => 'New']);
        }
    }

    public function getOrdersInQueueAttribute()
    {
        return \App\Models\Order::where(function ($query) {
            $query->where('seller_id', $this->id)
                  ->orWhere('bd_id', $this->id);
        })
        ->whereNotIn('status', ['completed', 'cancelled'])
        ->count();
    }
}