<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gigpackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'gig_id',
        'title',
        'description',
        'source_file',
        'resulation',
        'ravision',
        'delivery_time',
        'total',
        'type',
    ];
}
