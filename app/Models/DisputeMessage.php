<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DisputeMessage extends Model
{
    use HasFactory;

    protected $fillable = ['dispute_id', 'sender_id', 'sender_role', 'message', 'media'];

    protected $casts = ['media' => 'array'];

    // Yahan fix hai: Full path use karein taake Laravel ko confusion na ho
    public function sender()
    {
        return $this->belongsTo(\App\Models\Users::class, 'sender_id');
    }

    public function dispute()
    {
        return $this->belongsTo(Dispute::class, 'dispute_id');
    }
}