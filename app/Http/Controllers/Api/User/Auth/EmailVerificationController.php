<?php

namespace App\Http\Controllers\Api\User\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\EmailVerificationRequest;
use App\Http\Requests\Auth\ForgetPasswordRequest;
use App\Models\User;
use App\Notifications\EmailVerificationNotification;
use App\Traits\ApiResponse;
use Exception;
use Ichtrojan\Otp\Otp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Dispatch;
use Illuminate\Http\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Validate;

class EmailVerificationController extends Controller
{
    private $otp;
    public function __construct(){
        $this->otp = new Otp;
    }
    public function emailVerification(EmailVerificationRequest $request)
{
    $otp1 = $this->otp->validate($request->email,$request->code);
    if(!$otp1->status)
        return ApiResponse::sendResponse(401, "Invalid Verification Code", []);
    $user = User::where("email", $request->email)->first();
    if (!$user) {
        return ApiResponse::sendResponse(404, "Invalid email", []);
    }
    if ($user->email_verified_at) {
        return ApiResponse::sendResponse(200, "User Already Verified", []);
    }
    $user->update(["email_verified_at" => now()]);
    return ApiResponse::sendResponse(200, "User Verified Successfully", []);
}

    public function resendVerificationEmail(ForgetPasswordRequest $request)
{
    $user = User::where('email', $request->email)->first();
    if (!$user) {
        return ApiResponse::sendResponse(404, 'Invalid email', []);
    }
    if ($user->email_verified_at) {
        return ApiResponse::sendResponse(200, 'User already verified', []);
    }
    try {
        $user->notify(new EmailVerificationNotification());
        $message = 'A new verification email has been sent to your registered address.';
    } catch (Exception $e) {
        Log::error('Email sending failed: ' . $e->getMessage());
        $message = 'There was a problem sending the verification email. Please try again later.';
    }
    return ApiResponse::sendResponse(200, $message, []);
}

}
