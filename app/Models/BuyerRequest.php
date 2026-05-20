<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BuyerRequest extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'title',
        'client_id',
        'description',
        'category_id',
        'price',
        'date',
        'visibility',
        'invite_bds', // make sure this is fillable
        'media',      // 🆕 Ye naya column humne add kiya hai taake media save ho sake
    ];

    protected $casts = [
        'invite_bds' => 'array',  // This will cast the JSON to an array automatically.
        'media'      => 'array',  // 🆕 Ye database ke JSON ko automatically array mein convert kar dega
    ];

    public function client()
    {
        return $this->hasOne(Users::class, "id", 'client_id');
    }
    
    public function offers()
    {
        return $this->hasMany(Offer::class, "buyer_request_id", 'id');
    }
    
    public function category(){
        return $this->hasOne(Category::class, 'id', 'category_id');
    }
    
    public function subcategory(){
        return $this->hasOne(SubCategory::class, 'id', 'subcategory_id');
    }
}