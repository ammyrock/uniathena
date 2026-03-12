<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    use HasFactory;

    protected $fillable = ['reference_number', 'doctor_id', 'patient_id', 'date', 'start_time', 'end_time', 'status', 'cancellation_reason'];

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }
}
