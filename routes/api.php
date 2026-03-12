<?php

use App\Http\Controllers\Api\DoctorAvailabilityController;
use App\Http\Controllers\Api\AppointmentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Apply rate limiting: max 60 requests per minute per IP
Route::middleware('throttle:60,1')->group(function () {
    Route::post('/doctor-availability', [DoctorAvailabilityController::class, 'store']);
    Route::get('/appointments/available-slots', [AppointmentController::class, 'availableSlots']);
    Route::post('/appointments/book', [AppointmentController::class, 'book']);
    Route::post('/appointments/{id}/cancel', [AppointmentController::class, 'cancel']);
    Route::post('/appointments/{id}/reschedule', [AppointmentController::class, 'reschedule']);
});
