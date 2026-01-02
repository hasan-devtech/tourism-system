<?php

use App\Http\Controllers\Api\Admin\ActivityController;
use App\Http\Controllers\Api\Admin\AuthAdminController;
use App\Http\Controllers\Api\SuperAdmin\CountryController;
use App\Http\Controllers\Api\SuperAdmin\CityController;
use App\Http\Controllers\Api\Company\Auth\RegisterationInviteController;
use App\Http\Controllers\Api\SuperAdmin\AdminController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return "admin";
});
// Route::controller(AuthAdminController::class)->middleware(["auth:admin"])->group(function(){
//     Route::post("send-invite-link",[RegisterationInviteController::class,"sendInviteLink"]);
//     Route::get("logout",[AuthAdminController::class,"logout"]);
// });
//Route::post("login",[AuthAdminController::class,"login"]);





// Route::controller(CountryController::class)->middleware("auth:admin")->group(function(){
//     Route::get("countries/show/{country_id}","show");
//     Route::get("countries/show/cities/{country_id}","citiesByCountryId");
//     Route::get("countries/all","index");
// });




// Route::put("countries/update",[CountryController::class,"updateCountry"]);
// 

// Route::controller(RegisterationInviteController::class)->group(function(){});

// Route::controller(UserAuthController::class)->group(function(){
//     Route::post("register","register");
//     Route::post("login","login");
//     Route::post("logout","logout")->middleware("auth:user");
// });
