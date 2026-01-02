<?php

namespace App\Http\Middleware;

use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureIsSuperAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next)
    {
        $admin = Auth::guard('admin')->user(); // Make sure to use the correct guard
        if ($admin && $admin->role && $admin->role->name === 'Super Admin'&& $admin->role->type === 'super_admin') {
            return $next($request);
        }

        // If the admin is not a super_admin, redirect or return an error
        return ApiResponse::sendResponse(403,"Forbidden",[]);
    }
}
