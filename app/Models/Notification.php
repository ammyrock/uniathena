<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = ['appointment_id', 'type', 'message', 'sent'];

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }
}
