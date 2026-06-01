<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $query = Appointment::with(['patient', 'doctor', 'encounter']);

        if ($request->has('search')) {
            $query->whereHas('patient', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%');
            });
        }

        $appointments = $query->latest('scheduled_at')->paginate(10)->withQueryString();

        $stats = [
            'total_today' => Appointment::whereDate('scheduled_at', now()->today())->count(),
            'scheduled' => Appointment::whereDate('scheduled_at', now()->today())->where('status', 'scheduled')->count(),
            'checked_in' => Appointment::whereDate('scheduled_at', now()->today())->where('status', 'checked_in')->count(),
            'completed' => Appointment::whereDate('scheduled_at', now()->today())->where('status', 'completed')->count(),
        ];

        return Inertia::render('Appointments/Index', [
            'appointments' => $appointments,
            'filters' => $request->only(['search']),
            'stats' => $stats,
            'patients' => Patient::orderBy('name')->get(),
            'doctors' => User::role('Doctor')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return Inertia::render('Appointments/Form', [
            'isEditing' => false,
            'appointment' => new Appointment(),
            'patients' => Patient::orderBy('name')->get(),
            'doctors' => User::role('Doctor')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:users,id',
            'scheduled_at' => 'required|date',
            'status' => 'required|in:scheduled,checked_in,completed,cancelled',
            'visit_reason' => 'nullable|string',
        ]);

        Appointment::create($validated);

        return redirect()->route('appointments.index')->with('success', 'Appointment scheduled successfully.');
    }

    public function edit(Appointment $appointment)
    {
        return Inertia::render('Appointments/Form', [
            'isEditing' => true,
            'appointment' => $appointment,
            'patients' => Patient::orderBy('name')->get(),
            'doctors' => User::role('Doctor')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Appointment $appointment)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:users,id',
            'scheduled_at' => 'required|date',
            'status' => 'required|in:scheduled,checked_in,completed,cancelled',
            'visit_reason' => 'nullable|string',
        ]);

        $appointment->update($validated);

        return redirect()->route('appointments.index')->with('success', 'Appointment updated successfully.');
    }

    public function destroy(Appointment $appointment)
    {
        $appointment->delete();

        return redirect()->route('appointments.index')->with('success', 'Appointment deleted successfully.');
    }

    public function updateStatus(Request $request, Appointment $appointment)
    {
        $validated = $request->validate([
            'status' => 'required|in:scheduled,checked_in,completed,cancelled',
        ]);

        $appointment->update($validated);

        return redirect()->back()->with('success', 'Appointment status updated to ' . $validated['status']);
    }
}
