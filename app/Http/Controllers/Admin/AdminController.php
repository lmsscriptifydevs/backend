<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminController extends Controller
{


    /////Admin Login
    public function login()  {
        return view('login.pages.login');
    }
    public function submit_login(Request $req)
    {

        $credentials = $req->validate([
            'email' => 'required',
            'password' => 'required|min:4',

        ]);

        if (Auth::attempt($credentials)) {
            $user = Auth::user();
            if (in_array($user->role, ['admin', 'isAdmin'])) {
                return redirect('/');
            }
            Auth::logout();
        }
        return redirect()->back()->withErrors('Invalid email or password. Use an admin account.');
    }
    public function index(){
        return view('admin.pages.index');
    }



    //Basic Tabble
    public function  table1()  {
        return view('admin.pages.sidebar.table1');
    }

    //Dashboard Analytics
    public function  analytics(Request $request)  {
        return view('admin.pages.sidebar.analytics');
    }

    // Call Flags / Voice Violations View
    public function callFlags() {
        $flags = \App\Models\CallFlag::with(['user', 'conversation'])->orderBy('created_at', 'desc')->get();
        return view('admin.pages.call_flags', compact('flags'));
    }
}
