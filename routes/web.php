<?php

use App\Http\Controllers\AttractionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BusController;
use App\Http\Controllers\BusStopController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DriverApplicationController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\PlannerController;
use App\Http\Controllers\RouteController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin/login');

Route::prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/login', [
            AuthController::class,
            'showLogin',
        ])->name('login');

        Route::post('/login', [
            AuthController::class,
            'login',
        ])->name('login.submit');

        Route::post('/logout', [
            AuthController::class,
            'logout',
        ])->name('logout');

        Route::middleware('admin.auth')->group(function () {
            Route::get('/dashboard', [
                DashboardController::class,
                'index',
            ])->name('dashboard');

            /*
            |--------------------------------------------------------------------------
            | Users
            |--------------------------------------------------------------------------
            */

            Route::get('users', [
                UserController::class,
                'index',
            ])->name('users.index');

            Route::patch('users/{uid}/role', [
                UserController::class,
                'updateRole',
            ])->name('users.role');

            /*
            |--------------------------------------------------------------------------
            | Bus Routes Management
            |--------------------------------------------------------------------------
            */

            Route::post('routes/import', [
                RouteController::class,
                'importJson',
            ])->name('routes.import');

            Route::get('routes', [
                RouteController::class,
                'index',
            ])->name('routes.index');

            Route::get('routes/create', [
                RouteController::class,
                'create',
            ])->name('routes.create');

            Route::post('routes', [
                RouteController::class,
                'store',
            ])->name('routes.store');

            Route::get('routes/{route}', [
                RouteController::class,
                'show',
            ])->name('routes.show');

            Route::get('routes/{route}/edit', [
                RouteController::class,
                'edit',
            ])->name('routes.edit');

            Route::put('routes/{route}', [
                RouteController::class,
                'update',
            ])->name('routes.update');

            Route::patch('routes/{route}/status', [
                RouteController::class,
                'updateStatus',
            ])->name('routes.status');

            Route::delete('routes/{route}', [
                RouteController::class,
                'destroy',
            ])->name('routes.destroy');

            /*
            |--------------------------------------------------------------------------
            | Planners
            |--------------------------------------------------------------------------
            */

            Route::get('planners', [
                PlannerController::class,
                'index',
            ])->name('planners.index');

            /*
            |--------------------------------------------------------------------------
            | Attractions
            |--------------------------------------------------------------------------
            */

            Route::post('attractions/import', [
                AttractionController::class,
                'import',
            ])->name('attractions.import');

            Route::patch('attractions/{id}/status', [
                AttractionController::class,
                'updateStatus',
            ])->name('attractions.status');

            Route::resource(
                'attractions',
                AttractionController::class
            )->except(['show']);

            /*
            |--------------------------------------------------------------------------
            | Buses
            |--------------------------------------------------------------------------
            */

            Route::post('buses/import', [
                BusController::class,
                'import',
            ])->name('buses.import');

            Route::patch('buses/{bus}/status', [
                BusController::class,
                'updateStatus',
            ])->name('buses.status');

            Route::resource(
                'buses',
                BusController::class
            )->except(['show']);

            /*
            |--------------------------------------------------------------------------
            | Drivers
            |--------------------------------------------------------------------------
            */

            Route::get('drivers', [
                DriverController::class,
                'index',
            ])->name('drivers.index');

            Route::patch('drivers/{uid}/role', [
                DriverController::class,
                'updateRole',
            ])->name('drivers.role');

            Route::patch('drivers/{uid}/assign-bus', [
                DriverController::class,
                'assignBus',
            ])->name('drivers.assign-bus');

            Route::patch('drivers/{uid}/unassign-bus', [
                DriverController::class,
                'unassignBus',
            ])->name('drivers.unassign-bus');

            /*
            |--------------------------------------------------------------------------
            | Driver Applications
            |--------------------------------------------------------------------------
            */

            Route::get('applications', [
                DriverApplicationController::class,
                'index',
            ])->name('applications.index');

            Route::get('applications/{application}', [
                DriverApplicationController::class,
                'show',
            ])->name('applications.show');

            Route::patch(
                'applications/{application}/approve',
                [
                    DriverApplicationController::class,
                    'approve',
                ]
            )->name('applications.approve');

            Route::patch(
                'applications/{application}/reject',
                [
                    DriverApplicationController::class,
                    'reject',
                ]
            )->name('applications.reject');

            /*
            |--------------------------------------------------------------------------
            | Bus Stops
            |--------------------------------------------------------------------------
            */

            Route::post('bus-stops/import', [
                BusStopController::class,
                'import',
            ])->name('bus-stops.import');

            Route::resource(
                'bus-stops',
                BusStopController::class
            )->except(['show']);
        });
    });
