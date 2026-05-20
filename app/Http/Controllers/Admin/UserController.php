<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Users;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\Gig;

class UserController extends Controller
{
    public function index(Request $request)
{
    $query = Users::query();

    // Optional filters
    if ($request->has('search')) {
        $search = $request->get('search');
        $query->where('name', 'LIKE', "%{$search}%")
              ->orWhere('email', 'LIKE', "%{$search}%");
    }

    if ($request->has('role')) {
        $query->where('role', $request->get('role'));
    }

    if ($request->has('status')) {
        $query->where('status', $request->get('status'));
    }

    // Sorting
    if ($request->has('sort_by') && $request->has('sort_order')) {
        $query->orderBy($request->get('sort_by'), $request->get('sort_order'));
    } else {
        $query->latest();
    }

    $users = $query->paginate($request->get('limit', 10));
 log::info('users',['USER'=>$users]);
    return response()->json([
        'status' => true,
        'data' => $users
    ]);
}

public function updateUserStatus(Request $request, $id)
{
    $user = Users::findOrFail($id);

    $status = $request->input('status');

    $user->status = $status;

    // Automatically update is_banned based on status
    $user->is_banned = ($status === 'Banned');

    $user->save();

    return response()->json([
        'user' => $user,
        'message' => "User status updated to {$status}, is_banned = " . ($user->is_banned ? 'true' : 'false')
    ]);
}

public function updateRole(Request $request, Users $user)
{
    $request->validate([
        'role' => 'required',
    ]);

    $user->role = $request->role;
    $user->save();

    return response()->json(['message' => 'User role updated successfully']);
}



    public function updateStatus(Request $request, $id)
    {
        // Validate the request data
        $request->validate([
            'status' => 'required|in:publish,pending,suspended',
        ]);

        // Find the Gig record by ID
        $gig = Gig::find($id);

        if (!$gig) {
            return response()->json(['error' => 'Gig not found'], 404);
        }

        // Update the status field
        $gig->status = $request->input('status');
        $gig->save();

        return redirect('list-gig');
    }

    public function viewGig($id)
    {
        $data = Gig::with('media','faq','package')->FindOrFail($id);
        // dd($data);
        $packages = $data->package;
        $packageArray= array();
        foreach ($packages as $key => $value) {
            if($value->type=='basic'){
                $packageArray['basic']  = $value;
            }else if($value->type=='standard'){
                $packageArray['standard']  = $value;
            }else if($value->type=='premium'){
                $packageArray['premium']  = $value;
            }
        }
        return view('admin.pages.gig.view', get_defined_vars());
    }
}
