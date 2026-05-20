<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoginDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        "email",
        "device_token",
        "browser",
        "os",
        "country",
        "city",
        "state"
    ];
}
