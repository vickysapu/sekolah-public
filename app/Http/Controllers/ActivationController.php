<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ActivationController extends Controller
{
    public function show(Request $request, string $token)
    {
        return Inertia::render('Auth/Activate', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $broker = Password::broker('invitations');
        $user = $broker->getUser(['email' => $data['email']]);

        // hanya akun yang memang sedang diundang yang boleh diaktifkan
        if (! $user || $user->status !== 'invited') {
            throw ValidationException::withMessages(['email' => 'Tautan aktivasi tidak valid atau sudah tidak berlaku.']);
        }

        $status = $broker->reset($data + ['password_confirmation' => $request->input('password_confirmation')], function ($user, $password) {
            $user->forceFill([
                'password' => Hash::make($password),
                'status' => 'active',
                'email_verified_at' => now(), // email terbukti milik pemilik karena tautan dikirim ke sana
                'remember_token' => Str::random(60),
            ])->save();
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'Tautan aktivasi tidak valid atau sudah tidak berlaku.']);
        }

        return redirect()->route('login')->with('status', 'Akun aktif. Silakan masuk.');
    }
}