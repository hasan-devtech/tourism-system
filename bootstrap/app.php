<?php

use App\Console\Commands\CancelExpiredBookings;
use App\Http\Middleware\AdminRoleMiddleware;
use App\Http\Middleware\Authenticate;
use App\Http\Middleware\AuthenticateAdminOrCompany;
use App\Http\Middleware\CheckAdminRole;
use App\Http\Middleware\CheckAirlineRole;
use App\Http\Middleware\CheckRole;
use App\Http\Middleware\CheckTourRole;
use App\Http\Middleware\Company\ActivateCompany;
use App\Http\Middleware\EnsureIsSuperAdmin;
use App\Http\Middleware\Verified;
use App\Http\Middleware\Verify;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
        then:function(){
            Route::middleware("api")
            ->prefix("company")
            ->group(base_path("routes/company.php"));
            
            Route::middleware("api")
            ->prefix("admin")
            ->group(base_path("routes/admin.php"));
        }
    )
    ->withCommands([
        CancelExpiredBookings::class,
    ])
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            "role_admin" => CheckAdminRole::class,
            'super_admin' => EnsureIsSuperAdmin::class,
            "check_airline_role"=>CheckAirlineRole::class,
            "check_tour_role" =>CheckTourRole::class,
            "auth_all"=>Authenticate::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
    
