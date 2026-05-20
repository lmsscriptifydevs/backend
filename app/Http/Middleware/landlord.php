<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class landlord
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        if (Auth::user()->role != "landlord") {
            return response(['status' => false, 'message' => "You Are Not Allowed To Access because your not a Landlord"], 403);
            // return redirect()->back()->with(['message'=>"You Are Not Allowed To Access"],403);
        }
        return $next($request);
    }
}
