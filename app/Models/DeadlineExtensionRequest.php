<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeadlineExtensionRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'expert_id',
        'bd_id',
        'client_id',
        'extra_days',
        'reason',
        'client_reason',
        'status',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function expert()
    {
        return $this->belongsTo(Users::class, 'expert_id');
    }

    public function bd()
    {
        return $this->belongsTo(Users::class, 'bd_id');
    }

    public function client()
    {
        return $this->belongsTo(Users::class, 'client_id');
    }
}
