<?php

namespace App\Http\Controllers\Api\User\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Ichtrojan\Otp\Otp;

class ResetPasswordController extends Controller
{
    private $otp;
    public function __construct(){
        $this->otp = new Otp;
    }
    /**
     * Handle the incoming request.
     */
    public function resetPassword(ResetPasswordRequest $request)
    {
        $otp1 = $this->otp->validate($request->email,$request->code);
        if(!$otp1->status)
        return ApiResponse::sendResponse(401,"Verify Error",[]);
        $user = User::where("email",$request->email)->first();
        $user->update(["password"=>$request->password]);
        $user->tokens()->delete();
        return ApiResponse::sendResponse(200,"Resetting Password Successfully",[]);
    }
}
