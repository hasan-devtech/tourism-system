<?php

use App\Http\Controllers\Api\Admin\ActivityController;
use App\Http\Controllers\Api\Admin\AuthAdminController;
use App\Http\Controllers\Api\Admin\ShowBookingsController;
use App\Http\Controllers\Api\Company\Auth\LogController ;
use App\Http\Controllers\Api\Company\Auth\RegisterationInviteController;
use App\Http\Controllers\Api\Company\Issues\CompanyController;
use App\Http\Controllers\Api\SuperAdmin\CityController;
use App\Http\Controllers\Api\SuperAdmin\CountryController;
use App\Http\Controllers\Api\User\Auth\EmailVerificationController;
use App\Http\Controllers\Api\User\Auth\ForgetPasswordController;
use App\Http\Controllers\Api\User\Auth\ResetPasswordController;
use App\Http\Controllers\Api\User\Auth\AuthController;
use App\Http\Controllers\Api\User\Auth\SocialiteController;
use App\Http\Controllers\Api\Company\Issues\FlightController;
use App\Http\Controllers\Api\Company\Issues\TourController;
use App\Http\Controllers\Api\SuperAdmin\AdminController;
use App\Http\Controllers\Api\SuperAdmin\FoodController;
use App\Http\Controllers\Api\SuperAdmin\TourServicesController;
use App\Http\Controllers\Api\SuperAdmin\WalletController;
use App\Http\Controllers\Api\User\Issues\BookingController;
use App\Http\Controllers\Api\User\Issues\CommentController;
use App\Http\Controllers\Api\User\Issues\DeleteController;
use App\Http\Controllers\Api\User\Issues\FavoritesController;
use App\Http\Controllers\Api\User\Issues\RecommendationController;
use App\Http\Controllers\Api\User\issues\UCBookingController;
use Illuminate\Support\Facades\Route;

define('PAGINATION_COUNT',2);






Route::controller(AuthController::class)->group(function(){
    Route::post("register","register");
    Route::post("login","login");
    Route::get("logout","logout")->middleware(["auth:api"]);
    Route::post("currency","updateCurrency")->middleware(["auth:api"]);
    Route::post('user', 'update')->middleware(["auth:api"]);
    Route::post('user/avatar', 'uploadAvatar')->middleware(["auth:api"]);
});
Route::controller(SocialiteController::class)->group(function(){
    Route::post('auth/google', 'login');
    Route::post('set/password', 'setPassword')->middleware("auth:api");
    Route::get('user/details', 'details')->middleware("auth:api");
});
Route::controller(EmailVerificationController::class)->group(function(){
    Route::post("email-verfication","emailVerification");
    Route::post("resend/code","resendVerificationEmail");
});
Route::post("password/forget",[ForgetPasswordController::class,"forgetPassword"]);
Route::post("password/reset",[ResetPasswordController::class,"resetPassword"]);



Route::controller(CountryController::class)->middleware("auth_all")->group(function(){
    Route::get("countries/show/{country_id}","show");
    Route::get("countries/show/cities/{country_id}","citiesByCountryId");
    Route::get("countries/all","index");
    Route::get("countries/search","searchCountries");
});
Route::controller(CityController::class)->middleware("auth_all")->group(function(){
    Route::get("cities/show/{city_id}","show");
    Route::get("cities/all","index");
    Route::get("cities/search","searchCities");
});
Route::controller(ActivityController::class)->middleware("auth_all")->group(function(){
    Route::get("activities/show/{activity_id}","show");
    Route::get("activities/all","index");
    Route::get("activities/search","searchActivities");

});
Route::controller(TourServicesController::class)->middleware("auth_all")->group(function(){
    Route::get("services/show/{service_id}","show");
    Route::get("services/all","index");
    Route::get("services/search","searchServices");

});
Route::controller(FoodController::class)->middleware("auth_all")->group(function(){
    Route::get("foods/show/{service_id}","show");
    Route::get("foods/all","index");
    Route::get("foods/search","searchFoods");

});
Route::controller(FavoritesController::class)->middleware("auth:api")->group(function(){
    Route::post("favorites/add","addFavorite");
    Route::delete("favorites/remove/{id}","removeFavorite");
    Route::get('favorites', 'getFavorites');
});
Route::prefix("booking")->controller(BookingController::class)->middleware('auth:api')->group(function () {
    Route::post('create','createBooking');
    Route::get('all', 'getUserBookings');
    Route::get('details','showBooking');
    Route::get('confirm', 'confirmBooking');
});
Route::prefix("booking")->controller(UCBookingController::class)->middleware('auth:api')->group(function () {
    Route::delete('cancelled', 'deleteBooking');
});


Route::prefix("admin")->controller(AuthAdminController::class)->group(function(){
    Route::post("login","login");
    Route::get("logout","logout")->middleware(["auth:admin"]);
});
Route::post("admin/send-invite-link",[RegisterationInviteController::class,"sendInviteLink"])->middleware(["auth:admin"]);
Route::post("admin/activities/store",[ActivityController::class,"store"])->middleware("role_admin:Super Admin,Tours Admin");
Route::post("admin/services/store",[TourServicesController::class,"store"])->middleware("role_admin:Super Admin,Tours Admin");
Route::post("admin/foods/store",[FoodController::class,"store"])->middleware("role_admin:Super Admin,Airlines Admin");



Route::prefix("super_admin")->controller(CountryController::class)->middleware("super_admin")->group(function(){
    Route::post("countries/store","store");
    Route::post("countries/update/{country_id}","update");
    Route::delete("countries/delete/{country_id}","delete");
});
Route::prefix("super_admin")->controller(ActivityController::class)->middleware("role_admin:Super Admin")->group(function(){
    Route::post("activities/update/{activity_id}","update");
    Route::delete("activities/delete/{activity_id}","delete");
});
Route::prefix("super_admin")->controller(TourServicesController::class)->middleware("role_admin:Super Admin")->group(function(){
    Route::post("services/update/{service_id}","update");
    Route::delete("services/delete/{service_id}","delete");
});
Route::prefix("super_admin")->controller(FoodController::class)->middleware("role_admin:Super Admin")->group(function(){
    Route::post("foods/update/{food_id}","update");
    Route::delete("foods/delete/{food_id}","delete");
});
Route::prefix("super_admin")->controller(CityController::class)->middleware("super_admin")->group(function(){
    Route::post("cities/store","store");
    Route::post("cities/update/{city_id}","update");
    Route::delete("cities/delete/{city_id}","delete");
});
Route::prefix("super_admin")->controller(AdminController::class)->middleware("super_admin")->group(function(){
    Route::post("admins/store","store");
    Route::post("admins/update/{admin_id}","update");
    Route::get("admins/show/{admin_id}","show");
    Route::get("admins/all","index");
    Route::delete("admins/delete/{admin_id}","delete");
    Route::get("roles","getAdminRoles");
});

//Admins Control Companies Routes
Route::prefix("super_admin")->controller(CompanyController::class)->middleware("super_admin")->group(function(){
    Route::get("companies/all","index");
    Route::get("companies/inactive","showInactiveCompanies");
    Route::get("companies/active","showactiveCompanies");
    Route::get("companies/roles","getCompanyRoles");
});


Route::prefix("admin")->controller(CompanyController::class)->middleware("auth:admin")->group(function(){
    Route::get("companies/filter","filterCompany");
    Route::get("companies/show/{company_id}","showCompany");
    Route::get('files/commercial_register/{path}','show')
    ->where('path', '.*')
    ->name('files.commercial_register.show');
    Route::get("companies/activate/{company_id}","activateCompany");
    Route::get("companies/deactivate/{company_id}","deactivateCompany");
});
Route::prefix("admin/tour")->controller(CompanyController::class)->middleware("role_admin:Tours Admin")->group(function(){
    Route::get("companies","showTourCompanies");
});
Route::prefix("admin/airline")->controller(CompanyController::class)->middleware("role_admin:Airlines Admin")->group(function(){
    Route::get("companies","showAirlineCompanies");
});



Route::prefix('flight')->middleware(['auth:admin,company', 'check_airline_role'])->controller(FlightController::class)->group(function () {
    Route::post('store', 'store');
});
Route::get("flights/active",[FlightController::class,"showactiveFlights"])->middleware("auth:admin","role_admin:Super Admin,Airlines Admin");
Route::get("flights/inactive",[FlightController::class,"showInactiveFlights"])->middleware("auth:admin","role_admin:Super Admin,Airlines Admin");
Route::get("flights/all",[FlightController::class,"index"])->middleware("auth:admin","role_admin:Super Admin,Airlines Admin");
Route::get("flights/company/all",[FlightController::class,"companyFlights"])->middleware("auth:company","check_airline_role");
Route::get("flights/filter",[FlightController::class,"filter"])->middleware("auth:api");
Route::get("flight/showforupdate/{flight_id}",[FlightController::class,"showForUpdate"])->middleware("auth:admin,company","check_airline_role");
Route::delete("flight/delete/{flight_id}",[FlightController::class,"destroy"])->middleware("auth:admin,company","check_airline_role");
Route::post("flight/update/{flight_id}",[FlightController::class,"update"])->middleware("auth:admin,company","check_airline_role");
Route::get("flight/latest",[FlightController::class,"latest"])->middleware("auth:api");
Route::get("flight/recommendation",[RecommendationController::class,"recommendFlights"])->middleware("auth:api");
Route::get("flight/activate/{id}",[FlightController::class,"activate"])->middleware(["auth:admin"]);
Route::get('flight/show/{flight_id}',[FlightController::class,"show"])->middleware(["auth:admin,company,api"]);
Route::prefix("company")->controller(LogController::class)->group(function(){
    Route::get("details","Companydetails")->middleware(["auth:company"]);;
    Route::post("login","login");
    Route::get("logout","logout")->middleware(["auth:company"]);
});


Route::prefix('tour')->middleware(['auth:admin,company', 'check_tour_role'])->controller(TourController::class)->group(function () {
    Route::post('store', 'store');
    Route::delete('delete/{tour_id}', 'destroy');
    Route::get("activate/{tour_id}","activate")->middleware(["auth:admin"]);
});
Route::get('tour/show/{tour_id}',[TourController::class,"show"])->middleware(["auth:admin,company,api"]);
Route::get('tours/filter',[TourController::class,"filter"])->middleware(["auth:api"]);
Route::get("tours/all",[TourController::class,"index"])->middleware("auth:admin","role_admin:Super Admin,Tours Admin");
Route::get("tours/company/all",[TourController::class,"companyTours"])->middleware("auth:company","check_tour_role");


// Route::prefix("booking")->controller(BookingController::class)->middleware("auth:api")->group(function(){
//     Route::post("create","createBooking");
// });



Route::post("super_admin/add/money",[WalletController::class,"addFundsToWallet"])->middleware("super_admin");
Route::get("super_admin/details",[WalletController::class,"sDetails"])->middleware("auth:admin");


Route::prefix("comment")->controller(CommentController::class)->middleware("auth:api")->group(function () {
    Route::post('add', 'addComment');
    Route::post('edit/{comment_id}','editComment');
    Route::delete("delete/{comment_id}","destroy");
    Route::get('all', 'getComments');
});

Route::delete("user/delete",[DeleteController::class,"deleteAccount"])->middleware("auth:api");
Route::get("super_admin/user/archived",[DeleteController::class,"getArchivedUsers"])->middleware("super_admin");

Route::get("bookings/with/users",[ShowBookingsController::class,"getBookings"])->middleware("auth:admin","role_admin:Airlines Admin");










