<?php

use App\Http\Controllers\Api\EmployeeController;
use Illuminate\Support\Facades\Route;

// JSON API. Routes here are prefixed with /api.
// index, store, show, update (PUT; PATCH is routed too), destroy.
Route::apiResource('employees', EmployeeController::class);
