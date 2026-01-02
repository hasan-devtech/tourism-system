<?php

namespace App\Http\Controllers\Api\Company\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\CompanyResource;
use App\Models\Company;
use App\Notifications\LoginNotification;
use App\Traits\ApiResponse;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class LogController extends Controller
{
    public function login(LoginRequest $request){
        $company=Company::where("email",$request->email)->first();
        if(!$company)
        return ApiResponse::sendResponse(401,"Email Or Password Incorrect",[]);
        if($company->active != 1)
        return ApiResponse::sendResponse(403,"Forbidden",[]);
        if($company && Hash::check($request->password,$company->password)):
        $company->tokens()->delete();
        $token = $company->createToken("ApiToken")->plainTextToken;
        $company->token=$token;
        // try{
        // $company->notify(new LoginNotification());
        // }
        // catch (Exception $e) {
        //     Log::error('Email sending failed: ' . $e->getMessage());
        //     return ApiResponse::sendResponse(500,"Email sending failed",[]);
        // }
        return ApiResponse::sendResponse(200,"Company Logged In Successfully",new CompanyResource($company));
        endif;
        return ApiResponse::sendResponse(401,"Email Or Password Incorrect",[]);
    }
    public function logout(Request $request){
        $request->user()->guard(["company"])->tokens()->delete();
        return ApiResponse::sendResponse(200,"Logged Out Successfully",[]);
    }
    public function Companydetails(Request $request)
    {
        $company = $request->user();
        return ApiResponse::sendResponse(200,"Company Details",new CompanyResource($company));
    }

    
}
