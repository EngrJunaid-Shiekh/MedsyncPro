<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Inertia\Inertia;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index()
    {
        $settings = Setting::all()->pluck('value', 'key');
        
        if (isset($settings['pharmacy_logo'])) {
            $settings['logo_url'] = asset('storage/' . $settings['pharmacy_logo']);
        }

        return Inertia::render('Settings/Index', [
            'settings' => $settings,
        ]);
    }

    public function update(Request $request)
    {
        foreach ($request->all() as $key => $value) {
            if ($request->hasFile($key)) {
                $path = $request->file($key)->store('settings', 'public');
                Setting::set($key, $path);
            } else {
                Setting::set($key, $value);
            }
        }

    }
    
    public function getPrinters()
    {
        try {
            $printers = [];
            $os = PHP_OS_FAMILY;

            if ($os === 'Windows') {
                // Use Windows wmic to get printer names
                $output = shell_exec('wmic printer get name');
                if ($output) {
                    $lines = explode("\n", trim($output));
                    // Skip "Name" header
                    for ($i = 1; $i < count($lines); $i++) {
                        $name = trim($lines[$i]);
                        if ($name !== '') {
                            $printers[] = $name;
                        }
                    }
                }
            } else {
                // Assume Linux/Ubuntu
                // lpstat -a lists all printers: "printer_name accepting requests since..."
                $output = shell_exec('lpstat -a 2>/dev/null');
                if ($output) {
                    $lines = explode("\n", trim($output));
                    foreach ($lines as $line) {
                        if ($line !== '') {
                            // Extract only the printer name (first word before " accepting")
                            $parts = explode(' ', $line);
                            if (isset($parts[0])) {
                                $printers[] = $parts[0];
                            }
                        }
                    }
                }
            }

            return response()->json(['printers' => $printers]);
        } catch (\Exception $e) {
            return response()->json(['printers' => [], 'error' => $e->getMessage()], 500);
        }
    }
}
