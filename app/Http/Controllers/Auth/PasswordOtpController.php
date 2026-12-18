<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;

class PasswordOtpController extends Controller
{
    private const OTP_EXPIRES_MINUTES = 10;

    private const VERIFIED_SESSION_MINUTES = 5;

    public function verify(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'otp' => ['required', 'digits:6'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Masukkan alamat email dengan format yang benar.',
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.digits' => 'Kode OTP harus terdiri dari 6 angka.',
        ]);

        $email = Str::lower(trim($validated['email']));
        $attemptKey = 'password-otp-verify:'.hash('sha256', $email.'|'.$request->ip());

        if (Str::lower((string) $request->session()->get('password_otp_email')) !== $email) {
            throw ValidationException::withMessages([
                'otp' => 'Kode OTP tidak valid atau sudah kedaluwarsa. Periksa kode atau minta OTP baru.',
            ]);
        }

        if (RateLimiter::tooManyAttempts($attemptKey, 5)) {
            throw ValidationException::withMessages([
                'otp' => 'Terlalu banyak percobaan. Minta OTP baru setelah beberapa menit.',
            ]);
        }

        RateLimiter::hit($attemptKey, self::OTP_EXPIRES_MINUTES * 60);

        $reset = DB::table('password_reset_tokens')
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        $expired = ! $reset
            || ! $reset->created_at
            || now()->greaterThan(Carbon::parse($reset->created_at)->addMinutes(self::OTP_EXPIRES_MINUTES));

        if ($expired || ! Hash::check($validated['otp'], $reset->token)) {
            throw ValidationException::withMessages([
                'otp' => 'Kode OTP tidak valid atau sudah kedaluwarsa. Periksa kode atau minta OTP baru.',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->put([
            'password_otp_verified_email' => $reset->email,
            'password_otp_verified_at' => now()->timestamp,
        ]);
        $request->session()->forget('password_otp_email');

        DB::table('password_reset_tokens')->where('email', $reset->email)->delete();
        RateLimiter::clear($attemptKey);

        return back()->with('status', 'Email berhasil diverifikasi. Silakan buat kata sandi baru.');
    }

    public function reset(Request $request): RedirectResponse
    {
        $verifiedEmail = $request->session()->get('password_otp_verified_email');
        $verifiedAt = (int) $request->session()->get('password_otp_verified_at', 0);

        if (! $verifiedEmail || ! $verifiedAt || now()->timestamp - $verifiedAt > self::VERIFIED_SESSION_MINUTES * 60) {
            $request->session()->forget([
                'password_otp_verified_email',
                'password_otp_verified_at',
            ]);

            throw ValidationException::withMessages([
                'email' => 'Verifikasi OTP telah berakhir. Minta dan verifikasi OTP kembali.',
            ]);
        }

        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Masukkan alamat email dengan format yang benar.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi belum sama.',
            'password.min' => 'Kata sandi minimal :min karakter.',
            'password.letters' => 'Kata sandi harus memuat huruf.',
            'password.mixed' => 'Kata sandi harus memuat huruf besar dan huruf kecil.',
            'password.numbers' => 'Kata sandi harus memuat angka.',
            'password.symbols' => 'Kata sandi harus memuat simbol.',
            'password.uncompromised' => 'Kata sandi ini pernah ditemukan dalam kebocoran data. Gunakan kata sandi lain.',
        ]);

        if (Str::lower(trim($validated['email'])) !== Str::lower($verifiedEmail)) {
            throw ValidationException::withMessages([
                'email' => 'Email tidak sesuai dengan email yang telah diverifikasi.',
            ]);
        }

        $user = DB::transaction(function () use ($verifiedEmail, $validated) {
            $user = User::query()
                ->whereRaw('LOWER(email) = ?', [Str::lower($verifiedEmail)])
                ->lockForUpdate()
                ->first();

            if (! $user) {
                throw ValidationException::withMessages([
                    'email' => 'Akun tidak ditemukan. Silakan minta OTP kembali.',
                ]);
            }

            $user->forceFill([
                'password' => Hash::make($validated['password']),
                'remember_token' => Str::random(60),
            ])->save();

            DB::table('password_reset_tokens')->where('email', $user->getEmailForPasswordReset())->delete();

            return $user;
        });

        event(new PasswordReset($user));
        $request->session()->forget([
            'password_otp_email',
            'password_otp_verified_email',
            'password_otp_verified_at',
        ]);

        return redirect()->route('login')->with('status', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru.');
    }
}
