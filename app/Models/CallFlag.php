<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CallFlag extends Model
{
    use HasFactory;

    protected $fillable = [
        'conversation_id',
        'user_id',
        'transcript',
        'violation_type',
    ];

    public function user()
    {
        return $this->belongsTo(Users::class, 'user_id');
    }

    public function conversation()
    {
        return $this->belongsTo(Conversation::class, 'conversation_id');
    }
}
