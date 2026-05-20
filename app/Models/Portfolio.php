<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Portfolio extends Model
{
    use HasFactory;
    protected $fillable = [
        "user_id",
        "name",
        "email",
        "cv",
        "portfolio_url"
    ];
    public function getCvPathAttribute()
    {
        return asset('storage/' . $this->cv);
    }
}
