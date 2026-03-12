<?php

namespace Database\Seeders;

use App\Models\Doctor;
use Illuminate\Database\Seeder;

class DoctorSeeder extends Seeder
{
    public function run(): void
    {
        $specializations = ['Cardiology', 'Dermatology', 'Neurology', 'Pediatrics', 'Orthopedics'];
        
        for ($i = 1; $i <= 200; $i++) {
            Doctor::create([
                'name' => 'Dr. Doctor ' . $i,
                'email' => 'doctor' . $i . '@hospital.com',
                'specialization' => $specializations[array_rand($specializations)]
            ]);
        }
    }
}
