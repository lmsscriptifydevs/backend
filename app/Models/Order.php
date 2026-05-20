<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use App\Models\Users;
use App\Models\DeadlineExtensionRequest;


class Order extends Model
{
    use HasFactory, Notifiable;

     const STATUS_PENDING_ACCEPTANCE = 'pending_acceptance';
    const STATUS_ACTIVE = 'active';
    const STATUS_EXPERT_ASSIGNED = 'expert_assigned';
    const STATUS_PROJECT_STARTED = 'project_started' ;
    const STATUS_WORK_STARTED = 'Project Started';

    const STATUS_AWAITING_FILES = 'awaiting_files';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_SUBMITTED_TO_BD = 'submitted_to_bd';
    const STATUS_DELIVERED = 'delivered';
    const STATUS_COMPLETED = 'completed';
    const STATUS_DISPUTED = 'disputed';
    const STATUS_CANCELLED = 'cancelled';

   const  STATUS_BD_REVISION_REQUESTED = 'bd_revision_requested';
  const  STATUS_SELLER_REVISION_REQUESTED = 'seller_revision_requested';


    protected $appends = [
        'pending_deadline_extension',
    ];

    public function getPendingDeadlineExtensionAttribute()
    {
        return DeadlineExtensionRequest::where('order_id', $this->id)
            ->whereIn('status', ['pending_bd', 'pending_client'])
            ->first();
    }

    public function deadlineExtensionRequests()
    {
        return $this->hasMany(DeadlineExtensionRequest::class, 'order_id', 'id');
    }

    protected $fillable = [
        'offer_id',
        'seller_id',
        'client_id',
        'gig_id',
        'bd_id',
        'package_id',
        'price',
        'status',
        'delivered_at',
        'delivery_message',
        'delivery_attachments',
        'type',
        'buyer_id',
        'payment_method',
        'transfer_receipt_path',
        'assignment_notes',

        // Revision fields
        'revision_count',
        'revision_notes',
        'last_revision_requested_at',
        'revision_limit',

        // Dispute fields
        'dispute_reason',
        'dispute_evidence',
        'dispute_category',
        'disputed_at',
        'disputed_by',
        'resolved_at',
        'resolved_by',
        'resolution',
        'refund_amount',
        'admin_notes',
        'payment_held',
        'dispute_resolution_days',
    ];

    protected $casts = [
        'delivery_attachments' => 'array',
        'dispute_evidence' => 'array',
        'delivered_at' => 'datetime',
        'last_revision_requested_at' => 'datetime',
        'disputed_at' => 'datetime',
        'resolved_at' => 'datetime',
        'refund_amount' => 'decimal:2',
        'payment_held' => 'boolean',
    ];

    // Relationships
    public function seller()
    {
        return $this->belongsTo(Users::class, 'seller_id', 'id');
    }

    public function bd()
    {
        return $this->belongsTo(Users::class, 'bd_id', 'id');
    }

    public function buyerrequest()
    {
        return $this->belongsTo(BuyerRequest::class, 'buyer_request_id', 'id');
    }
    public function offer()
    {
        return $this->belongsTo(Offer::class, 'offer_id', 'id');
    }


    public function client()
    {
        return $this->belongsTo(Users::class, 'client_id', 'id');
    }

    public function gig()
    {
        return $this->belongsTo(Gig::class, 'gig_id', 'id');
    }

    public function package()
    {
        return $this->belongsTo(Gigpackage::class, 'package_id', 'id');
    }

    public function disputedBy()
    {
        return $this->belongsTo(Users::class, 'disputed_by', 'id');
    }

    public function resolvedBy()
    {
        return $this->belongsTo(Users::class, 'resolved_by', 'id');
    }

    // Events
    protected static function booted()
    {
        static::created(function ($order) {
            $seller = Users::find($order->seller_id);
            if ($seller && method_exists($seller, 'evaluateLevel')) {
                $seller->evaluateLevel();
            }
        });

        static::saved(function ($order) {
            $startedStatuses = ['active', 'expert_assigned', 'Project Started', 'project started', 'project_started'];
            if (in_array(strtolower($order->status), array_map('strtolower', $startedStatuses))) {
                // Check if group chat already exists for this order
                $exists = \App\Models\Conversation::where('order_id', $order->id)->exists();
                if (!$exists) {
                    $conversation = \App\Models\Conversation::create([
                        'order_id' => $order->id,
                        'is_group' => true,
                        'title'    => "Order #{$order->id} Group Chat",
                    ]);
                    
                    // Attach participants: Client, Expert, BD, and Admins
                    $participantIds = [];
                    if ($order->client_id) $participantIds[] = $order->client_id;
                    if ($order->seller_id) $participantIds[] = $order->seller_id;
                    if ($order->bd_id) $participantIds[] = $order->bd_id;
                    
                    // Fetch Admins
                    $admins = \App\Models\Users::where('role', 'admin')->pluck('id')->toArray();
                    $participantIds = array_merge($participantIds, $admins);
                    
                    // Filter out duplicates and nulls
                    $participantIds = array_unique(array_filter($participantIds));
                    
                    $conversation->participants()->attach($participantIds);
                    
                    // Send an initial message to the group
                    $message = new \App\Models\Message();
                    $message->conversation_id = $conversation->id;
                    $message->sender_id = $order->bd_id ?: ($order->client_id ?: (reset($admins) ?: 1));
                    $message->receiver_id = null;
                    $message->message = "👋 GrapeTask Group Chat created for Order #{$order->id}. Client, Expert, BD, and Admin are connected here!";
                    $message->message_type = 'text';
                    $message->read = false;
                    $message->save();
                }
            }
        });
    }
}
