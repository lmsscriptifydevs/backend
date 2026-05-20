<?php



namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WithdrawalRequest extends Model
{
    use HasFactory;

   protected $fillable = [
    'user_id',
    'amount',
    'note',
    'status',
    'processing_fee',
    'net_amount',
    'processed_at',
    'rejection_reason',
    'transaction_id',
    'payment_method',          // <-- new
    'bank_account_number',     // <-- new
    'routing_number',          // <-- new
    'account_holder_name'      // <-- new
];


    protected $casts = [
        'amount' => 'decimal:2',
        'processing_fee' => 'decimal:2',
        'net_amount' => 'decimal:2',
        'processed_at' => 'datetime'
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(Users::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }
}
