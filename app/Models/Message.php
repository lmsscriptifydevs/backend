<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Message extends Model
{
    use HasFactory;

    protected $fillable = [
        'conversation_id',
        'sender_id',
        'receiver_id',
        'message',
        'message_type',
        'file_path',
        'file_name',
        'file_size',
        'read',
        'offer_id',
        'read_by',
        'deleted_by',
    ];

    protected $casts = [
        'read' => 'boolean',
        'read_by' => 'array',
        'deleted_by' => 'array',
    ];

    protected $appends = ['file_url'];

    public function getFileUrlAttribute()
    {
        return $this->file_path ? asset('storage/' . $this->file_path) : null;
    }

    public function sender()
    {
        return $this->belongsTo(Users::class, 'sender_id');
    }

    public function receiver()
    {
        return $this->belongsTo(Users::class, 'receiver_id');
    }

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    public function offer()
    {
        return $this->belongsTo(Offer::class);
    }
}
