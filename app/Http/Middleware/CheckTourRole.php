<?php

namespace App\Http\Middleware;

use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckTourRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = null;
        // Check for company guard
        if (Auth::guard('company')->check()) {
            $user = Auth::guard('company')->user();
            if ($user->role->name !== 'Tour Company' || $user->active == false) {
                return ApiResponse::sendResponse(403,"Forbidden",[]);
            }
        }

        // Check for admin guard
        elseif (Auth::guard('admin')->check()) {
            $user = Auth::guard('admin')->user();
            if ($user->role->name !=='Tours Admin') {
                return ApiResponse::sendResponse(403,"Forbidden",[]);
            }
        }
        // If no valid guard is found, return unauthorized
        if (!$user) {
            return ApiResponse::sendResponse(401,"Unauthorized",[]); 
        }

        return $next($request);
    }
}
