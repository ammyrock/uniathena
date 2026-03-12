<?php

namespace App\Listeners;

use App\Events\AppointmentBooked;
use App\Jobs\SendAppointmentNotification;

// Listener: Responds when AppointmentBooked event is fired
class SendBookingNotification
{
    // Handle the event - this runs automatically when event is fired
    public function handle(AppointmentBooked $event): void
    {
        // Dispatch the notification job to queue
        SendAppointmentNotification::dispatch($event->appointment);
    }
}
