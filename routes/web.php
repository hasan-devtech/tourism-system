<?php

use App\Http\Controllers\Api\Company\Auth\RegisterationInviteController;
use Illuminate\Support\Facades\Route;


Route::get('/', function () {
    return view('welcome');
});

// Route::controller(SocialiteController::class)->group(function(){
//     Route::get("google1","redirectToGoogle");
// });
// Route::controller(SocialiteController::class)->group(function(){
//     Route::get("auth/google/callback","handleCallback");
// });
Route::get('/registration-form', [RegisterationInviteController::class, 'showRegistrationForm'])
    ->name('registration-form')
    ->middleware('signed');
Route::post("registration",[RegisterationInviteController::class,"registerCompany"])->name("registration");
