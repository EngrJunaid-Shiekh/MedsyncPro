<?php

namespace App\Http\Controllers;

use App\Models\Encounter;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Inertia\Inertia;

class EncounterController extends Controller
{
    public function create(Request $request)
    {
        $appointment = Appointment::with('patient')->findOrFail($request->appointment_id);
        
        // Ensure only one encounter per appointment
        $existingEncounter = Encounter::where('appointment_id', $appointment->id)->first();
        if ($existingEncounter) {
            return redirect()->route('encounters.edit', $existingEncounter->id);
        }

        return Inertia::render('Encounters/Form', [
            'isEditing' => false,
            'appointment' => $appointment,
            'patient' => $appointment->patient,
            'encounter' => new Encounter([
                'appointment_id' => $appointment->id,
                'patient_id' => $appointment->patient_id,
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'appointment_id' => 'required|exists:appointments,id',
            'patient_id' => 'required|exists:patients,id',
            'soap_notes' => 'required|array',
            'soap_notes.subjective' => 'nullable|string',
            'soap_notes.objective' => 'nullable|string',
            'soap_notes.assessment' => 'nullable|string',
            'soap_notes.plan' => 'nullable|string',
            'vitals' => 'required|array',
            'vitals.bp' => 'nullable|string',
            'vitals.temp' => 'nullable|string',
            'vitals.pulse' => 'nullable|string',
            'vitals.weight' => 'nullable|string',
        ]);

        $validated['doctor_id'] = auth()->id();

        $encounter = Encounter::create($validated);

        // Update appointment status to completed
        Appointment::where('id', $validated['appointment_id'])->update(['status' => 'completed']);

        return redirect()->route('appointments.index')->with([
            'success' => 'Encounter saved and appointment completed.',
            'last_encounter_id' => $encounter->id
        ]);
    }

    public function edit(Encounter $encounter)
    {
        return Inertia::render('Encounters/Form', [
            'isEditing' => true,
            'encounter' => $encounter->load('patient', 'appointment'),
            'patient' => $encounter->patient,
            'appointment' => $encounter->appointment,
        ]);
    }

    public function update(Request $request, Encounter $encounter)
    {
        $validated = $request->validate([
            'soap_notes' => 'required|array',
            'vitals' => 'required|array',
        ]);

        $encounter->update($validated);

        return redirect()->route('appointments.index')->with('success', 'Encounter updated.');
    }
}
