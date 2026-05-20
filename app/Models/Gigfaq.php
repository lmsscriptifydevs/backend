<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gigfaq extends Model
{
    use HasFactory;
    protected $fillable = [
        'gig_id',
        'question',
        'answer'
    ];
}
