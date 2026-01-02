<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\Admin\AdminResource;
use App\Models\Admin;
use App\Notifications\LoginNotification;
use App\Traits\ApiResponse;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthAdminController extends Controller
{
    public function login(LoginRequest $request){
        $admin=Admin::where("email",$request->email)->first();
        if($admin && Hash::check($request->password,$admin->password)):
        $admin->tokens()->delete();
        $token = $admin->createToken("ApiToken")->plainTextToken;
        $admin->token=$token;
        // try{
        // $admin->notify(new LoginNotification());
        // }
        // catch (Exception $e) {
        //     Log::error('Email sending failed: ' . $e->getMessage());
        //     return ApiResponse::sendResponse(500,"Email sending failed",[]);
        // }
        return ApiResponse::sendResponse(200,"Admin Logged In Successfully",new AdminResource($admin));
        endif;
        return ApiResponse::sendResponse(401,"Email Or Password Incorrect",[]);
    }

    
    public function logout(Request $request){
        $request->user()->guard(["admin"])->tokens()->delete();
        return ApiResponse::sendResponse(200,"Logged Out Successfully",[]);
    }
}
