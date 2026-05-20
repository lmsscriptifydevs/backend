<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Models\DisputeMessage;
use Illuminate\Http\Request;

class DisputeController extends Controller
{
    /**
     * 1. Naya Dispute Create Karna
     */
    public function store(Request $request)
    {
        $request->validate([
            'issue_type' => 'required|string',
            'description' => 'required|string',
            'media.*'    => 'file|mimes:jpg,jpeg,png,pdf,docx|max:5120'
        ]);

        $dispute = Dispute::create([
            'user_id'     => auth()->id(),
            'issue_type'  => $request->issue_type,
            'description' => $request->description,
            'status'      => 'open'
        ]);

        $mediaFiles = [];
        if ($request->hasFile('media')) {
            $uploadFolder = 'uploads/assets/disputes';   // ← YE CHANGE KIYA HAI

            foreach ($request->file('media') as $file) {
                $fileName = time() . '_' . bin2hex(random_bytes(4)) . '.' . $file->getClientOriginalExtension();
                
                $file->move($uploadFolder, $fileName);   // Direct move custom folder mein
                
                $fullUrl = url($uploadFolder . '/' . $fileName);   // Full URL banega
                $mediaFiles[] = ['file_path' => $fullUrl];
            }
        }

        // Pehla message
        DisputeMessage::create([
            'dispute_id'  => $dispute->id,
            'sender_id'   => auth()->id(),
            'sender_role' => 'user',
            'message'     => $request->description,
            'media'       => $mediaFiles
        ]);

        return response()->json([
            'status'    => 'success',
            'message'   => 'Dispute registered successfully',
            'ticket_id' => $dispute->id
        ], 201);
    }

    /**
     * 2. Dispute Details + Chat History
     */
    public function show($id)
    {
        $dispute = Dispute::with(['messages.sender'])->findOrFail($id);

        return response()->json([
            "ticket_id"   => $dispute->id,
            "issue_type"  => $dispute->issue_type,
            "description" => $dispute->description,
            "status"      => $dispute->status,
            "messages"    => $dispute->messages->map(function ($msg) {
                return [
                    "id"      => $msg->id,
                    "message" => $msg->message,
                    "sender"  => [
                        "name" => $msg->sender->fname . " " . $msg->sender->lname . 
                                  ($msg->sender_role == 'support' ? ' (Support Team)' : ' (Customer)'),
                        "role" => $msg->sender_role
                    ],
                    "media"   => $msg->media ?? []
                ];
            })
        ]);
    }

    /**
     * 3. Reply Bhejna
     */
    public function sendReply(Request $request, $id)
    {
        $request->validate([
            'message' => 'nullable|string',
            'media.*' => 'file|mimes:jpg,jpeg,png,pdf,docx|max:5120'
        ]);

        $dispute = Dispute::findOrFail($id);

        $mediaFiles = [];
        if ($request->hasFile('media')) {
            $uploadFolder = 'uploads/assets/disputes';   // ← YE BHI CHANGE KIYA HAI

            foreach ($request->file('media') as $file) {
                $fileName = time() . '_' . bin2hex(random_bytes(4)) . '.' . $file->getClientOriginalExtension();
                
                $file->move($uploadFolder, $fileName);
                
                $fullUrl = url($uploadFolder . '/' . $fileName);
                $mediaFiles[] = ['file_path' => $fullUrl];
            }
        }

        $role = (auth()->user()->role == 'admin') ? 'support' : 'user';

        DisputeMessage::create([
            'dispute_id'  => $id,
            'sender_id'   => auth()->id(),
            'sender_role' => $role,
            'message'     => $request->message,
            'media'       => $mediaFiles
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Reply sent successfully'
        ]);
    }
}