<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use phpDocumentor\Reflection\Types\This;

class Category extends Model
{
    use HasFactory;
    protected $fillable = [
        'name', 'description', 'image'
    ];

    public function getImageAttribute($image){
        if ($image) {
           return asset('uploads/category'). '/' . $image;
        }else{
            return asset('uploads/category/category.png');
        }

        // if ($image) {
        //     return asset('images'). '/' . $image;
        //  }else{
        //      return asset('images/1874laptop.jpg');
        //  }
    }
    public function gigs(){
        return $this->hasMany(Gig::class, "category_id", 'id');
    }
    public function subCategory(){
        return $this->hasMany(SubCategory::class, 'category_id', 'id');
    }
   
  
    
}
