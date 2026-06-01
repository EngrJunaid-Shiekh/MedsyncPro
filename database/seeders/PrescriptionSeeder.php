<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Patient;
use App\Models\Drug;
use App\Models\User;

class PrescriptionSeeder extends Seeder
{
    public function run(): void
    {
        $patients = Patient::all();
        $drugs = Drug::all();
        $doctor = User::whereHas('roles', function($q) { $q->where('name', 'doctor'); })->first() ?? User::first();

        if ($patients->isEmpty() || $drugs->isEmpty()) {
            return;
        }

        foreach ($patients as $patient) {
            $prescription = Prescription::create([
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'status' => 'pending',
                'created_at' => '2026-01-28 ' . rand(9, 17) . ':' . rand(0, 59) . ':00',
            ]);

            // Add 1-3 items per prescription
            $itemsCount = rand(1, 3);
            for ($i = 0; $i < $itemsCount; $i++) {
                $drug = $drugs->random();
                PrescriptionItem::create([
                    'prescription_id' => $prescription->id,
                    'drug_id' => $drug->id,
                    'dosage' => '1 ' . $drug->form,
                    'frequency' => 'Twice daily',
                    'duration' => '7 days',
                    'quantity' => 14,
                    'notes' => 'Take after meals',
                ]);
            }
        }
    }
}
