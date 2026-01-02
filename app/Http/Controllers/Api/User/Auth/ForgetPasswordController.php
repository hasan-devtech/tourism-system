<?php

namespace App\Http\Controllers\Api\User\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgetPasswordRequest;
use App\Models\User;
use App\Notifications\ResetPasswordVerificationNotification;
use App\Traits\ApiResponse;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ForgetPasswordController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function forgetPassword(ForgetPasswordRequest $request)
    {
        $email=$request->only("email");
        $user=User::where("email",$email)->first();
        if(!$user)
        return ApiResponse::sendResponse(404,"Invalid email",[]);
        try{
        $user->notify(new ResetPasswordVerificationNotification());
        }
        catch (Exception $e) {
            Log::error('Email sending failed: ' . $e->getMessage());
            return ApiResponse::sendResponse(200,"Email sending failed",[]);
        }
        return ApiResponse::sendResponse(200,"Reset Password Code Has Been Sent",[]);
    }
}
