<?php

namespace App\Http\Controllers\Api\User\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SetPasswordRequest;
use App\Http\Requests\Auth\SocialLoginRequest;
use App\Http\Resources\User\UserResource;
use App\Http\Resources\User\UserSocial;
use App\Models\User;
use App\Traits\ApiResponse;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite; // For Socialite::driver()




class SocialiteController extends Controller
{
    public function login(SocialLoginRequest $request)
    {
        try {
            $accessToken = $request->input('access_token');
            $googleUser = Socialite::driver('google')->userFromToken($accessToken);
            $user = User::where('email', $googleUser->getEmail())->first();
            if ($user) {
                // Update user details
                $user->update([
                    'name' => $googleUser->getName(),
                    'social_id' => $googleUser->getId(),
                    'social_type' => 'google',
                ]);
            } else {
                // Create a new user
                $user = User::create([
                    'name' => $googleUser->getName(),
                    'email' => $googleUser->getEmail(),
                    'social_id' => $googleUser->getId(),
                    'social_type' => 'google',
                    'password' => Hash::make(uniqid()),
                    "email_verified_at" =>now()
                ]);
            }
            if ($googleUser->getAvatar()) {
                $avatarUrl = $googleUser->getAvatar();
                $avatarContents = Http::get($avatarUrl)->body();

                // Add the avatar to the user's media collection
                $user->addMediaFromStream($avatarContents)
                    ->usingFileName('avatar.jpg')
                    ->toMediaCollection('avatar');
            }
            $user->tokens()->delete();
            $token = $user->createToken('ApiToken')->plainTextToken;
            $user->token=$token;
    
        return ApiResponse::sendResponse(200,"Logged in successfully",new UserSocial($user) );
        } catch (Exception $exception) {
            // Handle specific exceptions here
            if ($exception) {
                return ApiResponse::sendResponse(400,'message Google Sign-In error: ' . $exception->getMessage(),[]);
            }
            return  ApiResponse::sendResponse(500,"An error occurred",[]);
        }
    }

    public function setPassword(SetPasswordRequest $request)
{
    $user = $request->user();
    $user->update([
        'password' => $request->input('password'),
    ]);
    return ApiResponse::sendResponse(200,"Password set successfully",[]);
}

    public function details(Request $request)
    {
        $user = $request->user();
        return ApiResponse::sendResponse(200,"User Details",new UserResource($user));
    }
    
}
