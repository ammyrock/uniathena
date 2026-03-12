<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\DoctorAvailability;
use App\Models\Appointment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentBookingTest extends TestCase
{
    use RefreshDatabase;  // Reset database after each test

    // Test 1: Successfully book an appointment
    public function test_can_book_appointment_successfully()
    {
        // Step 1: Create test data
        $doctor = Doctor::create([
            'name' => 'Dr. Test',
            'email' => 'doctor@test.com',
            'specialization' => 'Cardiology'
        ]);

        $patient = Patient::create([
            'name' => 'Patient Test',
            'email' => 'patient@test.com',
            'phone' => '1234567890'
        ]);

        DoctorAvailability::create([
            'doctor_id' => $doctor->id,
            'date' => now()->addDay()->format('Y-m-d'),  // Tomorrow
            'start_time' => '09:00',
            'end_time' => '17:00',
            'slot_duration' => 30
        ]);

        // Step 2: Try to book appointment
        $response = $this->postJson('/api/appointments/book', [
            'doctor_id' => $doctor->id,
            'patient_id' => $patient->id,
            'date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '09:30'
        ]);

        // Step 3: Check if booking was successful
        $response->assertStatus(201);  // 201 = Created
        $response->assertJson([
            'message' => 'Appointment booked successfully'
        ]);

        // Step 4: Verify appointment exists in database
        $this->assertDatabaseHas('appointments', [
            'doctor_id' => $doctor->id,
            'patient_id' => $patient->id,
            'status' => 'booked'
        ]);
    }

    // Test 2: Prevent double booking of same slot
    public function test_cannot_book_same_slot_twice()
    {
        // Step 1: Create test data
        $doctor = Doctor::create([
            'name' => 'Dr. Test',
            'email' => 'doctor@test.com',
            'specialization' => 'Cardiology'
        ]);

        $patient1 = Patient::create([
            'name' => 'Patient 1',
            'email' => 'patient1@test.com',
            'phone' => '1111111111'
        ]);

        $patient2 = Patient::create([
            'name' => 'Patient 2',
            'email' => 'patient2@test.com',
            'phone' => '2222222222'
        ]);

        DoctorAvailability::create([
            'doctor_id' => $doctor->id,
            'date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '17:00',
            'slot_duration' => 30
        ]);

        // Step 2: First patient books the slot
        $this->postJson('/api/appointments/book', [
            'doctor_id' => $doctor->id,
            'patient_id' => $patient1->id,
            'date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '09:30'
        ]);

        // Step 3: Second patient tries to book SAME slot
        $response = $this->postJson('/api/appointments/book', [
            'doctor_id' => $doctor->id,
            'patient_id' => $patient2->id,
            'date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '09:00',  // Same time!
            'end_time' => '09:30'
        ]);

        // Step 4: Should get error
        $response->assertStatus(409);  // 409 = Conflict
        $response->assertJson([
            'error' => 'Slot already booked'
        ]);

        // Step 5: Verify only ONE appointment exists
        $this->assertEquals(1, Appointment::count());
    }

    // Test 3: Cannot book appointment in the past
    public function test_cannot_book_past_date()
    {
        // Step 1: Create test data
        $doctor = Doctor::create([
            'name' => 'Dr. Test',
            'email' => 'doctor@test.com',
            'specialization' => 'Cardiology'
        ]);

        $patient = Patient::create([
            'name' => 'Patient Test',
            'email' => 'patient@test.com',
            'phone' => '1234567890'
        ]);

        // Step 2: Try to book appointment with YESTERDAY's date
        $response = $this->postJson('/api/appointments/book', [
            'doctor_id' => $doctor->id,
            'patient_id' => $patient->id,
            'date' => now()->subDay()->format('Y-m-d'),  // Yesterday!
            'start_time' => '09:00',
            'end_time' => '09:30'
        ]);

        // Step 3: Should get validation error
        $response->assertStatus(422);  // 422 = Validation Error
        $response->assertJsonValidationErrors(['date']);

        // Step 4: Verify NO appointment was created
        $this->assertEquals(0, Appointment::count());
    }
}
