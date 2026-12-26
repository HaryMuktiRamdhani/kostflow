<?php

namespace App\Http\Controllers;

use App\Notifications\SendEmailOtpNotification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class OtpVerificationController extends Controller
{
    private const OTP_TTL_MINUTES = 10;

    private const MAX_ATTEMPTS = 5;

    private const RESEND_COOLDOWN_SECONDS = 60;

    public static function sendOtpForUser(object $user): bool
    {
        $cooldownKey = "otp:cooldown:{$user->id}";

        if (Cache::has($cooldownKey)) {
            return false;
        }

        $otp = (string) random_int(100000, 999999);

        Cache::put("otp:verify:{$user->id}", Hash::make($otp), now()->addMinutes(self::OTP_TTL_MINUTES));
        Cache::put("otp:attempts:{$user->id}", 0, now()->addMinutes(self::OTP_TTL_MINUTES));
        Cache::put($cooldownKey, true, now()->addSeconds(self::RESEND_COOLDOWN_SECONDS));

        try {
            $user->notify(new SendEmailOtpNotification($otp));
        } catch (\Throwable $e) {
            Cache::forget($cooldownKey);
            Log::error('Gagal mengirim email OTP verifikasi', [
                'user_id' => $user->id,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return false;
        }

        return true;
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->to($this->redirectPath($user));
        }

        $validated = $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Masukkan kode OTP 6 digit.',
            'otp.digits' => 'Kode OTP harus berupa 6 angka.',
        ]);

        $otpKey = "otp:verify:{$user->id}";
        $attemptsKey = "otp:attempts:{$user->id}";
        $hashedOtp = Cache::get($otpKey);

        if (! $hashedOtp) {
            return back()->withErrors([
                'otp' => 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang kode baru.',
            ]);
        }

        $attempts = (int) Cache::get($attemptsKey, 0);

        if ($attempts >= self::MAX_ATTEMPTS) {
            Cache::forget($otpKey);

            return back()->withErrors([
                'otp' => 'Terlalu banyak percobaan salah. Silakan kirim ulang kode OTP baru.',
            ]);
        }

        if (! Hash::check($validated['otp'], $hashedOtp)) {
            $nextAttempts = $attempts + 1;
            Cache::put($attemptsKey, $nextAttempts, now()->addMinutes(self::OTP_TTL_MINUTES));

            if ($nextAttempts >= self::MAX_ATTEMPTS) {
                Cache::forget($otpKey);

                return back()->withErrors([
                    'otp' => 'Terlalu banyak percobaan salah. Silakan kirim ulang kode OTP baru.',
                ]);
            }

            $remaining = self::MAX_ATTEMPTS - $nextAttempts;

            return back()->withErrors([
                'otp' => "Kode OTP tidak cocok. Sisa percobaan: {$remaining} kali.",
            ]);
        }

        Cache::forget($otpKey);
        Cache::forget($attemptsKey);
        Cache::forget("otp:cooldown:{$user->id}");

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return redirect()->to($this->redirectPath($user))
            ->with('success', 'Email berhasil diverifikasi! Selamat datang di KostFlow.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->to($this->redirectPath($user));
        }

        if (Cache::has("otp:cooldown:{$user->id}")) {
            return back()->withErrors([
                'otp' => 'Tunggu 60 detik sebelum meminta kode OTP baru.',
            ]);
        }

        if (! self::sendOtpForUser($user)) {
            return back()->withErrors([
                'otp' => 'Gagal mengirim kode OTP ke email kamu. Silakan coba beberapa saat lagi.',
            ]);
        }

        return back()->with('status', 'otp-sent');
    }

    private function redirectPath(object $user): string
    {
        return $user->hasAnyRole(['super_admin', 'owner', 'staff'])
            ? url('/admin')
            : route('home');
    }
}