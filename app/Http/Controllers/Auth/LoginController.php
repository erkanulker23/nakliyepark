<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\BlockedEmail;
use App\Models\BlockedIp;
use App\Models\BlockedPhone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    /** Hesabın var olup olmadığını ele vermemek için tüm başarısız girişlerde aynı mesaj. */
    private const INVALID_CREDENTIALS = 'Girdiğiniz e-posta veya şifre hatalı.';

    /** Hesap başına deneme sınırı: farklı IP'lerden yapılan şifre denemelerini de durdurur. */
    private function attemptOrFail(Request $request, string $logMessage): void
    {
        $email = Str::lower($request->string('email')->trim()->value());
        $limits = ['login:'.sha1($email.'|'.$request->ip()) => 5, 'login:'.sha1($email) => 30];

        foreach ($limits as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw ValidationException::withMessages([
                    'email' => ['Çok fazla deneme yapıldı. '.max(1, (int) ceil(RateLimiter::availableIn($key) / 60)).' dakika sonra tekrar deneyin.'],
                ]);
            }
        }

        if (Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            RateLimiter::clear(array_key_first($limits));

            return;
        }

        foreach (array_keys($limits) as $key) {
            RateLimiter::hit($key, 900);
        }
        Log::warning($logMessage, ['email' => $email, 'ip' => $request->ip(), 'user_agent' => Str::limit((string) $request->userAgent(), 200)]);

        throw ValidationException::withMessages(['email' => [self::INVALID_CREDENTIALS]]);
    }

    public function showLoginForm(Request $request)
    {
        // CSRF token'ı yenile - form açıldığında fresh token olsun
        $request->session()->regenerateToken();
        
        return view('auth.login');
    }

    public function showAdminLoginForm(Request $request)
    {
        // Zaten admin olarak giriş yapmışsa panele yönlendir (guest middleware kullanılmadığı için burada kontrol)
        if (Auth::check() && Auth::user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }
        $request->session()->put('url.intended', route('admin.dashboard'));
        // CSRF token'ı yenile - form açıldığında fresh token olsun
        $request->session()->regenerateToken();

        return view('auth.login', ['admin_login' => true]);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'E-posta adresi gerekli.',
            'email.email' => 'Geçerli bir e-posta adresi girin.',
            'password.required' => 'Şifre gerekli.',
        ]);

        if (BlockedEmail::isBlocked($request->email)) {
            throw ValidationException::withMessages([
                'email' => ['Bu e-posta adresi engellenmiştir.'],
            ]);
        }

        if (BlockedIp::isBlocked($request->ip())) {
            throw ValidationException::withMessages([
                'email' => ['Erişim engellenmiştir.'],
            ]);
        }

        $this->attemptOrFail($request, 'Failed login attempt');

        $user = Auth::user();

        // Normal giriş sayfasında admin hesapları kabul etme; bilgi vermeden hatalı giriş gibi göster
        if ($user->isAdmin()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages([
                'email' => [self::INVALID_CREDENTIALS],
            ]);
        }

        if ($user->isBlocked()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages([
                'email' => ['Hesabınız engellenmiştir.'],
            ]);
        }

        if ($user->phone && BlockedPhone::isBlocked($user->phone)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages([
                'email' => ['Hesabınız engellenmiştir.'],
            ]);
        }

        $request->session()->regenerate();
        $request->session()->forget('info');

        if ($user->isAdmin()) {
            return redirect()->intended(route('admin.dashboard'));
        }
        if ($user->isNakliyeci()) {
            return redirect()->intended(route('nakliyeci.dashboard'));
        }

        return redirect()->intended(route('musteri.dashboard'));
    }

    /** Sadece yönetici hesabı ile giriş; /yonetici/admin formundan çağrılır */
    public function loginAdmin(Request $request)
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (BlockedEmail::isBlocked($request->email)) {
            throw ValidationException::withMessages([
                'email' => ['Bu e-posta adresi engellenmiştir.'],
            ]);
        }

        if (BlockedIp::isBlocked($request->ip())) {
            throw ValidationException::withMessages([
                'email' => ['Erişim engellenmiştir.'],
            ]);
        }

        $this->attemptOrFail($request, 'Admin login failed');

        $user = Auth::user();

        if ($user->isBlocked()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages([
                'email' => ['Hesabınız engellenmiştir.'],
            ]);
        }

        if (! $user->isAdmin()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages([
                'email' => [self::INVALID_CREDENTIALS],
            ]);
        }

        $request->session()->regenerate();
        // 419 sonrası kalan "Sayfa yenilendi. Lütfen tekrar giriş yapın." gibi info flash'ını temizle; panele girince bu mesaj çıkmasın
        $request->session()->forget('info');

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
