<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\DoctorAvailability;
use App\Events\AppointmentBooked;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AppointmentController extends Controller
{
    // Get available time slots for a doctor on a specific date
    public function availableSlots(Request $request)
    {
        // Validate input - doctor must exist and date must be today or future
        $validator = Validator::make($request->all(), [
            'doctor_id' => 'required|exists:doctors,id',
            'date' => 'required|date|after_or_equal:today'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Check if doctor has set availability for this date
        $availability = DoctorAvailability::where('doctor_id', $request->doctor_id)
            ->where('date', $request->date)
            ->first();

        if (!$availability) {
            return response()->json(['message' => 'No availability found'], 404);
        }

        // Get all already booked slots for this doctor on this date
        $bookedSlots = Appointment::where('doctor_id', $request->doctor_id)
            ->where('date', $request->date)
            ->where('status', 'booked')
            ->get(['start_time', 'end_time']);

        // Generate all possible slots based on doctor's availability
        $slots = [];
        $currentTime = strtotime($availability->start_time);
        $endTime = strtotime($availability->end_time);
        $slotDuration = $availability->slot_duration * 60; // Convert minutes to seconds

        // Loop through time slots from start to end
        while ($currentTime < $endTime) {
            $slotEndTime = $currentTime + $slotDuration;
            
            // Only add slot if it fits within availability window
            if ($slotEndTime <= $endTime) {
                $startTimeFormatted = date('H:i:s', $currentTime);
                $endTimeFormatted = date('H:i:s', $slotEndTime);
                
                // Check if this slot is already booked
                $isBooked = false;
                foreach ($bookedSlots as $booking) {
                    if ($booking->start_time == $startTimeFormatted && $booking->end_time == $endTimeFormatted) {
                        $isBooked = true;
                        break;
                    }
                }

                // Add to available slots only if not booked
                if (!$isBooked) {
                    $slots[] = [
                        'start_time' => date('H:i', $currentTime),
                        'end_time' => date('H:i', $slotEndTime)
                    ];
                }
            }
            // Move to next slot
            $currentTime = $currentTime + $slotDuration;
        }

        return response()->json(['slots' => $slots]);
    }

    // Book a new appointment
    public function book(Request $request)
    {
        // Validate all required fields
        $validator = Validator::make($request->all(), [
            'doctor_id' => 'required|exists:doctors,id',
            'patient_id' => 'required|exists:patients,id',
            'date' => 'required|date|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            // Use database transaction to prevent double booking
            // This ensures if two people try to book same slot simultaneously, only one succeeds
            $appointment = DB::transaction(function () use ($request) {
                // Lock the row to prevent concurrent bookings
                // lockForUpdate() prevents other transactions from reading this data until we're done
                $exists = Appointment::where('doctor_id', $request->doctor_id)
                    ->where('date', $request->date)
                    ->where('start_time', $request->start_time)
                    ->where('status', 'booked')
                    ->lockForUpdate()
                    ->exists();

                // If slot already booked, throw error
                if ($exists) {
                    throw new \Exception('Slot already booked');
                }

                // Create the appointment - generate reference number here
                $referenceNumber = 'APT-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 10));
                
                $appointment = Appointment::create([
                    'reference_number' => $referenceNumber,
                    'doctor_id' => $request->doctor_id,
                    'patient_id' => $request->patient_id,
                    'date' => $request->date,
                    'start_time' => $request->start_time,
                    'end_time' => $request->end_time,
                    'status' => 'booked'
                ]);

                // Fire event - listener will handle notification
                event(new AppointmentBooked($appointment));

                return $appointment;
            });

            return response()->json([
                'message' => 'Appointment booked successfully',
                'reference_number' => $appointment->reference_number,
                'data' => $appointment
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 409);
        }
    }

    // Cancel an existing appointment
    public function cancel(Request $request, $id)
    {
        // Cancellation reason is mandatory
        $validator = Validator::make($request->all(), [
            'cancellation_reason' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Find the appointment
        $appointment = Appointment::find($id);

        if (!$appointment) {
            return response()->json(['error' => 'Appointment not found'], 404);
        }

        // Prevent cancelling already cancelled appointment
        if ($appointment->status === 'cancelled') {
            return response()->json(['error' => 'Appointment already cancelled'], 400);
        }

        // Update status to cancelled and store reason
        // This makes the slot available again for other patients
        $appointment->update([
            'status' => 'cancelled',
            'cancellation_reason' => $request->cancellation_reason
        ]);

        return response()->json(['message' => 'Appointment cancelled successfully']);
    }

    // Reschedule an existing appointment to a new time slot
    public function reschedule(Request $request, $id)
    {
        // Validate new date and time
        $validator = Validator::make($request->all(), [
            'date' => 'required|date|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Find the appointment to reschedule
        $appointment = Appointment::find($id);

        if (!$appointment) {
            return response()->json(['error' => 'Appointment not found'], 404);
        }

        // Cannot reschedule cancelled appointments
        if ($appointment->status === 'cancelled') {
            return response()->json(['error' => 'Cannot reschedule cancelled appointment'], 400);
        }

        try {
            // Use transaction to ensure new slot is available
            DB::transaction(function () use ($appointment, $request) {
                // Check if new slot is available (excluding current appointment)
                $exists = Appointment::where('doctor_id', $appointment->doctor_id)
                    ->where('date', $request->date)
                    ->where('start_time', $request->start_time)
                    ->where('status', 'booked')
                    ->where('id', '!=', $appointment->id)  // Exclude current appointment
                    ->lockForUpdate()
                    ->exists();

                if ($exists) {
                    throw new \Exception('New slot already booked');
                }

                // Update appointment with new date and time
                // Old slot automatically becomes available
                $appointment->update([
                    'date' => $request->date,
                    'start_time' => $request->start_time,
                    'end_time' => $request->end_time
                ]);
            });

            return response()->json([
                'message' => 'Appointment rescheduled successfully',
                'data' => $appointment
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 409);
        }
    }
}
