<?php

namespace App\Events;

use App\Models\Appointment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

// Event: Fired when an appointment is booked
class AppointmentBooked
{
    use Dispatchable, SerializesModels;

    public $appointment;

    // Store the appointment data when event is fired
    public function __construct(Appointment $appointment)
    {
        $this->appointment = $appointment;
    }
}
