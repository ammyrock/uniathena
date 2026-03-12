<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DoctorAvailability;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DoctorAvailabilityController extends Controller
{
    // Create doctor availability schedule
    public function store(Request $request)
    {
        // Validate all required fields
        $validator = Validator::make($request->all(), [
            'doctor_id' => 'required|exists:doctors,id',  // Doctor must exist
            'date' => 'required|date|after_or_equal:today',  // Can't set past dates
            'start_time' => 'required|date_format:H:i',  // Format: 09:00
            'end_time' => 'required|date_format:H:i|after:start_time',  // Must be after start
            'slot_duration' => 'required|integer|min:1'  // In minutes (e.g., 30)
        ]);

        // Return errors if validation fails
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Save availability to database
        $availability = DoctorAvailability::create([
            'doctor_id' => $request->doctor_id,
            'date' => $request->date,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'slot_duration' => $request->slot_duration
        ]);

        // Return success response
        return response()->json([
            'message' => 'Availability created successfully',
            'data' => $availability
        ], 201);
    }
}
