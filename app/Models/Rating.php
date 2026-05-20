<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Users;

class Rating extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id',
        'seller_id',
        'gig_id',
        'order_id',
        'ratings',
        'comments'
    ];
    public function seller()
    {
        return $this->hasOne(Users::class, "id", 'seller_id');
    }

    public function user()
    {
        return $this->hasOne(Users::class, "id", 'user_id');
    }
  public function gig()
{
    return $this->belongsTo(Gig::class, 'gig_id', 'id');
}
    public function order()
    {
        return $this->hasOne(Order::class, "id", 'order_id');
    }


protected static function booted()
{
    static::created(function ($rating) {
        $seller = $rating->seller;
        $seller->evaluateLevel();
    });
}



}
