<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id', 'name', 'description', 'image'
    ];

    public function getImageAttribute($image){
        if ($image) {
           return asset('uploads/category/subcategory'). '/' . $image;
        }else{
            return asset('uploads/category/subcategory/image.png');
        }
    }
    public function category(){
        return $this->hasOne(Category::class, 'id', 'category_id');
    }
   
}
