<?php

namespace App\Http\Middleware;

use App\Models\Users;
use Illuminate\Auth\Middleware\Authenticate as Middleware;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string|null
     */
    protected function redirectTo($request)
    {
        if (! $request->expectsJson()) {
            return route('login');
            if (!Users::user() || Users::user()->role != 'freelancer'  ||  Users::user()->role != 'businessDeveloper' || Users::user()->role != 'client') {
                return route('login');
            } 
        }
    
        if (! $request->expectsJson()) {
            if (auth()->check() && auth()->user()->role != 'isAdmin') {
                return route('dashboard'); // Redirect admin to admin dashboard
            }
            return route('/'); // Redirect regular users to user dashboard
        }
    } 
}
