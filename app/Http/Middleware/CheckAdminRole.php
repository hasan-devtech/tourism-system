<?php

namespace App\Http\Middleware;

use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckAdminRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
    $user = Auth::guard('admin')->user();
    if (!$user) {
        return ApiResponse::sendResponse(401,"Unauthorized",[]);
    }
    foreach ($roles as $role) {
        if ($user->role->name === $role) {
            return $next($request);
        }
    }
    return ApiResponse::sendResponse(403,"Forbidden",[]); 
    }
}
