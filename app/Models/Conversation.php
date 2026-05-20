<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'is_group', 'order_id'];

    public function participants()
{
    return $this->belongsToMany(Users::class, 'conversation_user', 'conversation_id', 'user_id')->withTimestamps();
}


    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
