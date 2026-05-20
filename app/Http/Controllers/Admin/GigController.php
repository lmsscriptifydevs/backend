<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gig;
use Illuminate\Http\Request;

class GigController extends Controller
{
    public function listgig()
    {
        $data = Gig::with('category', 'subcategory', 'user')->get();
        // dd($data);
        return view('admin.pages.gig.list', get_defined_vars());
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
