<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Property extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'area_name', 'number_of_rooms','other_freture','monthly_price', 'phone', 'advert_duration','province','district','advert_duration2','image'
    ];

    public function getImageAttribute(){
        if($this->attributes['image'] == null){
            return asset('uploads/user/default.webp');
        }else{
        return asset('uploads/property').'/'.$this->attributes['image'];
        }
    }

    public function landlord()
    {
        return $this->hasOne(Users::class, 'id', 'user_id');
    }
}
