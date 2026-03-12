<?php

namespace Database\Seeders;

use App\Models\Patient;
use Illuminate\Database\Seeder;

class PatientSeeder extends Seeder
{
    public function run(): void
    {
        for ($i = 1; $i <= 100; $i++) {
            Patient::create([
                'name' => 'Patient ' . $i,
                'email' => 'patient' . $i . '@example.com',
                'phone' => '555-' . str_pad($i, 4, '0', STR_PAD_LEFT)
            ]);
        }
    }
}
