<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\PasswordResetOtpNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset OTP form.
     */
    public function create(Request $request): Response
    {
        if ($request->boolean('new')) {
            $oldEmail = $request->session()->get('password_otp_email')
                ?? $request->session()->get('password_otp_verified_email');

            if ($oldEmail) {
                DB::table('password_reset_tokens')->where('email', $oldEmail)->delete();
            }

            $request->session()->forget([
                'password_otp_email',
                'password_otp_verified_email',
                'password_otp_verified_at',
            ]);
        }

        return Inertia::render('Auth/ForgotPassword', [
            'status' => session('status'),
            'otpEmail' => session('password_otp_email'),
            'otpVerifiedEmail' => session('password_otp_verified_email'),
        ]);
    }

    /**
     * Send a one-time password reset code by email.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => 'required|email',
        ], [
            'email.required' => 'Masukkan alamat email yang terdaftar.',
            'email.email' => 'Masukkan alamat email dengan format yang benar.',
        ]);

        $email = Str::lower(trim((string) $request->input('email')));
        $requestKey = 'password-otp-request:'.hash('sha256', $email);

        if (RateLimiter::tooManyAttempts($requestKey, 1)) {
            return back()->withErrors([
                'email' => 'OTP baru saja diminta. Tunggu satu menit sebelum mencoba kembali.',
            ]);
        }

        RateLimiter::hit($requestKey, 60);

        $request->session()->forget([
            'password_otp_verified_email',
            'password_otp_verified_at',
        ]);
        $request->session()->put('password_otp_email', $email);

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if ($user) {
            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $hashedOtp = Hash::make($otp);

            try {
                DB::table('password_reset_tokens')->updateOrInsert(
                    ['email' => $user->getEmailForPasswordReset()],
                    ['token' => $hashedOtp, 'created_at' => now()],
                );

                $user->notify(new PasswordResetOtpNotification($otp));
            } catch (Throwable $exception) {
                try {
                    DB::table('password_reset_tokens')
                        ->where('email', $user->getEmailForPasswordReset())
                        ->where('token', $hashedOtp)
                        ->delete();
                } catch (Throwable) {
                    // Keep the response neutral even if token cleanup also fails.
                }

                Log::warning('Password reset OTP email could not be sent.', [
                    'exception' => $exception::class,
                ]);
            }
        }

        // Keep the response neutral so it does not disclose whether an email is registered.
        return back()->with('status', 'Jika email terdaftar dan layanan email tersedia, OTP enam digit akan dikirim. Masukkan OTP dan kata sandi baru pada formulir berikutnya.');
    }
}
