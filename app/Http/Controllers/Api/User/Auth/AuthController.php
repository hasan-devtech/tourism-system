<?php

namespace App\Http\Controllers\Api\User\Auth;

use App\Events\Provider\BookingEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\UpdateAccountRequest;
use App\Http\Resources\User\UserResource;
use App\Models\User;
use App\Notifications\EmailVerificationNotification;
use App\Notifications\LoginNotification;
use App\Traits\ApiResponse;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function register(RegisterRequest $request){
        $credentials = $request->validated();
        $user=User::create($credentials);
        try {
            $user->notify(new EmailVerificationNotification()); 
            $message = 'A verification email has been sent to your registered email address.';
        } catch (Exception $e) {
            Log::error('Email sending failed: ' . $e->getMessage());
            $message = 'There was a problem sending the verification email. Please try again later.';
        }
        return ApiResponse::sendResponse(201,$message,[]);
    }
    public function login(LoginRequest $request){
        $user=User::where("email",$request->email)->first();
        if(!($user && Hash::check($request->password,$user->password)))
        return ApiResponse::sendResponse(401,"Email Or Password Incorrect",[]);
        if (!$user->email_verified_at) {
            return ApiResponse::sendResponse(403,'You must verify your email to access this resource',[]);
        }
        $user->tokens()->delete();
        $token = $user->createToken("ApiToken")->plainTextToken;
        $user->token=$token;
        // try{
        // $user->notify(new LoginNotification());
        // }
        // catch (Exception $e) {
        //     Log::error('Email sending failed: ' . $e->getMessage());
        //     return ApiResponse::sendResponse(500,"Email sending failed",[]);
        // }
        return ApiResponse::sendResponse(200,"User Logged In Successfully",new UserResource($user));
    }

    public function logout(Request $request){
        $request->user()->guard(["api"])->tokens()->delete();
        return ApiResponse::sendResponse(200,"Logged Out Successfully",[]);
    }
    public function updateCurrency(Request $request)
    {
        $supportedCurrencies = config('currencies.supported');

        $request->validate([
            'currency' => 'required|string|in:' . implode(',', $supportedCurrencies),
        ]);

        $user = $request->user();
        $user->preferred_currency = $request->input('currency');
        $user->save();

        return ApiResponse::sendResponse(200,"Currency preference updated successfully",[]);
    }

        public function update(UpdateAccountRequest $request)
    {
        $user = $request->user();
        $user->update($request->validated());
        return ApiResponse::sendResponse(200,"User information updated successfully",new UserResource($user));
    }

    public function uploadAvatar(Request $request)
    {
        $user = $request->user();
        // $user->clearMediaCollection('avatar');
        $user->addMedia($request->file('avatar'))->toMediaCollection('avatar');

        return  ApiResponse::sendResponse(200,"Avatar uploaded successfully",new UserResource($user));
    }
}
