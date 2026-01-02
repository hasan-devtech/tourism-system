<?php

namespace App\Http\Controllers\Api\Company\Auth;

use App\Events\Admin\JobFailedEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\Company\RegisterRequest;
use App\Http\Requests\Auth\Company\SendEmailRequest;
use App\Jobs\SendRegistrationInvite;
use App\Mail\RegistrationInvite;
use App\Models\Company;
use App\Models\Role;
use App\Traits\ApiResponse;
use Exception;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;



class RegisterationInviteController extends Controller
{
    public function showRegistrationForm()
{
    $roles = Role::where('type', 'company')->get(); 
    if($roles->isEmpty()) return ApiResponse::sendResponse(404,"NO roles for company register",[]);
    return view("registration-form",compact("roles"));
}

    public function sendInviteLink(SendEmailRequest $request)
    {
        $roles = Role::where('type', 'company')->get(); 
        if($roles->isEmpty()) return ApiResponse::sendResponse(404,"NO roles for company register",[]);
        $email = $request->email;
        $oneTimeUrl = URL::temporarySignedRoute(
            'registration-form', 
            now()->addMinutes(40),
        );
        try {
            Mail::to($email)->send(new RegistrationInvite($oneTimeUrl, $email));
            return ApiResponse::sendResponse(200, "Invite Link Sent Successfully", []);
        } catch (Exception $e) {
            Log::error('Email sending failed: ' . $e->getMessage());}
            return ApiResponse::sendResponse(500, "Somthing Error", []);
    }
    public function registerCompany(RegisterRequest $request)
    {
        $file = $request->file('commercial_register_file');
        $filePath = $file->store('commercial_register_files', 'private');
        $company = Company::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone_number' => $request->phone_number,
            'password' => $request->password,
            'commercial_register_file' => $filePath,
            'role_id' => $request->role_id,
        ]);
        // return Apiresponse::sendResponse(201,"Company created successfully ",$company);
        return view("register-success");
    }
    
}
