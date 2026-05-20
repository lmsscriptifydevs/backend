<?php
namespace App\Http\Controllers;
 
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
 
class NotificationController extends Controller
{
    // ─── Middleware: Sanctum Token Auth ────────────────────────────────────────
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }
 
    // ─── 1. Saari Notifications (Read + Unread) ────────────────────────────────
    public function index()
    {
        $user = Auth::user();
 
        $notifications = $user->notifications()
            ->latest()
            ->paginate(20)
            ->through(function ($notification) {
                return [
                    'id'         => $notification->id,
                    'type'       => class_basename($notification->type), // e.g. "OrderCompletedNotification"
                    'data'       => $notification->data,                 // JSON array: {order_id, message}
                    'read_at'    => $notification->read_at,              // NULL = unread
                    'created_at' => $notification->created_at,
                ];
            });
 
        return response()->json([
            'status' => true,
            'data'   => $notifications,
        ]);
    }
 
    // ─── 2. Unread Count (Bell Icon Red Dot) ───────────────────────────────────
    public function unreadCount()
    {
        return response()->json([
            'status'       => true,
            'unread_count' => Auth::user()->unreadNotifications()->count(),
        ]);
    }
 
    // ─── 3. Single Notification Mark As Read ───────────────────────────────────
    public function markAsRead($id)
    {
        $notification = Auth::user()
            ->notifications()
            ->where('id', $id)
            ->first();
 
        if (!$notification) {
            return response()->json([
                'status'  => false,
                'message' => 'Notification not found',
            ], 404);
        }
 
        $notification->markAsRead();
 
        return response()->json([
            'status'  => true,
            'message' => 'Marked as read',
        ]);
    }
 
    // ─── 4. Sab Notifications Mark As Read ─────────────────────────────────────
    public function markAllAsRead()
    {
        Auth::user()->unreadNotifications->markAsRead();
 
        return response()->json([
            'status'  => true,
            'message' => 'All notifications marked as read',
        ]);
    }
}