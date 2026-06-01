<?php

namespace Database\Factories;

use App\Models\Encounter;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class EncounterFactory extends Factory
{
    protected $model = Encounter::class;

    public function definition(): array
    {
        return [
            'appointment_id' => Appointment::factory(),
            'patient_id' => Patient::factory(),
            'doctor_id' => User::factory(),
            'soap_notes' => [
                'subjective' => $this->faker->paragraph(),
                'objective' => $this->faker->paragraph(),
                'assessment' => $this->faker->sentence(),
                'plan' => $this->faker->sentence(),
            ],
            'vitals' => [
                'bp' => '120/80',
                'temp' => '98.6',
                'pulse' => '72',
                'weight' => '70kg',
            ],
        ];
    }
}
