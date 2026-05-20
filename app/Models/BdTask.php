<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BdTask extends Model
{
    use HasFactory;

    protected $fillable = [
        'bd_id',
        'title',
        'description',
        'category_id',
        'sub_category_id',
        'price',
        'delivery_date',
        'status',
    ];

    public function proposals()
    {
        return $this->hasMany(BdTaskProposal::class, 'task_id');
    }

    public function bd()
    {
        return $this->belongsTo(\App\Models\Users::class, 'bd_id');
    }
}
