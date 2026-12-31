<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\BlockedEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class ForgotPasswordController extends Controller
{
    /**
     * Şifremi unuttum formu (e-posta girişi).
     */
    public function showLinkRequestForm()
    {
        return view('auth.passwords.email');
    }

    /**
     * E-posta ile şifre sıfırlama linki gönder.
     */
    public function sendResetLinkEmail(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        if (BlockedEmail::isBlocked($request->email)) {
            throw ValidationException::withMessages([
                'email' => ['Bu e-posta adresi engellenmiştir.'],
            ]);
        }

        Password::sendResetLink(
            $request->only('email')
        );

        // Hesabın var olup olmadığını ele verme
        return back()->with('status', 'Bu e-posta ile kayıtlı bir hesap varsa şifre sıfırlama bağlantısı gönderildi.');
    }
}
