<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Spatie\Permission\Models\Role;
use Throwable;

class GithubAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('github')
            ->scopes(['read:user', 'user:email'])
            ->redirectUrl($this->redirectUrl())
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            $githubUser = Socialite::driver('github')
                ->redirectUrl($this->redirectUrl())
                ->user();
        } catch (Throwable) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Gagal login dengan GitHub. Silakan coba lagi.']);
        }

        $email = Str::lower((string) $githubUser->getEmail());

        if ($email === '') {
            return redirect()->route('login')
                ->withErrors(['email' => 'Akun GitHub ini tidak membagikan alamat email. Pastikan ada email terverifikasi di akun GitHub kamu.']);
        }

        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            $user = User::create([
                'name' => $githubUser->getName() ?: ($githubUser->getNickname() ?: Str::before($email, '@')),
                'email' => $email,
                'password' => Str::random(32),
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();

            if (Role::where('name', 'tenant')->exists()) {
                $user->assignRole('tenant');
            }
        } elseif (! $user->hasVerifiedEmail()) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        $destination = $user->hasAnyRole(['super_admin', 'owner', 'staff'])
            ? url('/admin')
            : route('dashboard');

        return redirect()->intended($destination);
    }

    private function redirectUrl(): string
    {
        return (string) (config('services.github.redirect') ?: url('/auth/github/callback'));
    }
}