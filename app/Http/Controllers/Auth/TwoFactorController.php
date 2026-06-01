<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\TwoFactorCodeMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Illuminate\Validation\ValidationException;

class TwoFactorController extends Controller
{
    public function index()
    {
        return Inertia::render('Auth/VerifyTwoFactor');
    }

    public function verify(Request $request)
    {
        $request->validate([
            'code' => 'required',
        ]);

        $user = Auth::user();

        if ($request->code === (string) $user->two_factor_code && $user->two_factor_expires_at->isFuture()) {
            $user->resetTwoFactorCode();
            
            $request->session()->put('two_factor_verified', true);

            return redirect()->intended(route('dashboard', absolute: false));
        }

        throw ValidationException::withMessages([
            'code' => 'The verification code is invalid or has expired.',
        ]);
    }

    public function resend(Request $request)
    {
        $user = Auth::user();
        
        $user->generateTwoFactorCode();
        
        Mail::to($user->email)->send(new TwoFactorCodeMail($user->two_factor_code));

        return back()->with('status', 'A new verification code has been sent to your email.');
    }
}
