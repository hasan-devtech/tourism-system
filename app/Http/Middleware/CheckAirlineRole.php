<?php

namespace App\Http\Middleware;

use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckAirlineRole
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
            if ($user->role->name !== 'Airline Company' || $user->active == false) {
                return ApiResponse::sendResponse(403,"Forbidden",[]);
            }
        }

        // Check for admin guard
        elseif (Auth::guard('admin')->check()) {
            $user = Auth::guard('admin')->user();
            if ($user->role->name !=='Airlines Admin') {
                return ApiResponse::sendResponse(403,"Forbidden",[]);
            }
        }
        // If no valid guard is found, return unauthorized
        if (!$user) {
            return ApiResponse::sendResponse(401,"Unauthorized",[]); 
        }

        return $next($request);

    //             // Check under admin guard
    //             $admin = Auth::guard('admin')->user();
    //             if ($admin && $admin->role->name == 'Airlines Admin') {
    //                 return $next($request);
    //             }
        
    //             // Check under company guard
    //             $company = Auth::guard('company')->user();
    //             if ($company && $company->role->name == 'Airline Company') {
    //                 return $next($request);
    //             }
        
    //             // If user does not have the required role, return unauthorized response
    //             return response()->json(['error' => 'Unauthorized.'], 403);
    }
}
