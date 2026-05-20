<?php

// app/Models/EscrowTransaction.php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EscrowTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'client_id',
        'freelancer_id',
        'escrow_transaction_id',
        'amount',
        'status',
        'escrow_data',
        'webhook_data'
    ];

    protected $casts = [
        'escrow_data' => 'array',
        'webhook_data' => 'array',
        'amount' => 'decimal:2'
    ];

    public function project()
    {
        return $this->belongsTo(Order::class);
    }

    public function client()
    {
        return $this->belongsTo(users::class, 'client_id');
    }

    public function freelancer()
    {
        return $this->belongsTo(users::class, 'freelancer_id');
    }
}
