<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BdTaskProposal extends Model
{
    use HasFactory;

    protected $fillable = [
        'task_id',
        'expert_id',
        'price',
        'delivery_date',
        'cover_letter',
        'status',
    ];

    public function task()
    {
        return $this->belongsTo(BdTask::class, 'task_id');
    }

    public function expert()
    {
        return $this->belongsTo(\App\Models\Users::class, 'expert_id');
    }
}
