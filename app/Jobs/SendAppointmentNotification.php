<?php

namespace App\Jobs;

use App\Models\Appointment;
use App\Models\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

// This job runs in background to send notifications
class SendAppointmentNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $appointment;

    // Receive appointment data when job is created
    public function __construct(Appointment $appointment)
    {
        $this->appointment = $appointment;
    }

    // This runs when queue worker processes the job
    public function handle(): void
    {
        // Create notification message
        $message = "Appointment booked successfully. Reference: {$this->appointment->reference_number}";

        // Save notification to database
        Notification::create([
            'appointment_id' => $this->appointment->id,
            'type' => 'booking_confirmation',
            'message' => $message,
            'sent' => true
        ]);

        // Simulate sending email by logging (in production, use real email service)
        Log::info("Email sent: {$message}");
    }
}
