<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\User;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $query = Patient::query();

        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%')
                  ->orWhere('phone', 'like', '%' . $request->search . '%');
        }

        $patients = $query->latest()->paginate(10)->withQueryString();

        return Inertia::render('Patients/Index', [
            'patients' => $patients,
            'filters' => $request->only(['search']),
            'doctors' => User::role('Doctor')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return Inertia::render('Patients/Form', [
            'isEditing' => false,
            'patient' => new Patient(),
            'doctors' => User::role('Doctor')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255|unique:patients,email',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|string',
            'medical_history_summary' => 'nullable|string',
            // Appointment fields
            'schedule_appointment' => 'boolean',
            'doctor_id' => 'required_if:schedule_appointment,true|exists:users,id',
            'scheduled_at' => 'required_if:schedule_appointment,true|date',
            'visit_reason' => 'nullable|string',
            'appointment_status' => 'required_if:schedule_appointment,true|in:scheduled,checked_in',
        ]);

        return DB::transaction(function () use ($validated) {
            $patient = Patient::create($validated);

            if (!empty($validated['schedule_appointment'])) {
                Appointment::create([
                    'patient_id' => $patient->id,
                    'doctor_id' => $validated['doctor_id'],
                    'scheduled_at' => $validated['scheduled_at'],
                    'status' => $validated['appointment_status'] ?? 'checked_in',
                    'visit_reason' => $validated['visit_reason'],
                ]);

                return redirect()->route('appointments.index')->with('success', 'Patient registered and appointment scheduled.');
            }

            return redirect()->route('patients.index')->with('success', 'Patient created successfully.');
        });
    }

    public function edit(Patient $patient)
    {
        return Inertia::render('Patients/Form', [
            'isEditing' => true,
            'patient' => $patient,
        ]);
    }

    public function update(Request $request, Patient $patient)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255|unique:patients,email,' . $patient->id,
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|string',
            'medical_history_summary' => 'nullable|string',
        ]);

        $patient->update($validated);

        return redirect()->route('patients.index')->with('success', 'Patient updated successfully.');
    }

    public function destroy(Patient $patient)
    {
        $patient->delete();

        return redirect()->route('patients.index')->with('success', 'Patient deleted successfully.');
    }
}
