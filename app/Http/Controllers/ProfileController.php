<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ImageCompressor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        $activeLease = $user->leases()
            ->with('room.property')
            ->whereIn('status', ['active', 'pending'])
            ->latest('start_date')
            ->first();

        $invoiceCount = $user->leases()
            ->withCount('invoices')
            ->get()
            ->sum('invoices_count');

        return view('pages.profile', [
            'user' => $user,
            'activeLease' => $activeLease,
            'invoiceCount' => $invoiceCount,
        ]);
    }

    public function updateProfile(Request $request, ImageCompressor $compressor): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]*$/'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.unique' => 'Alamat email sudah digunakan akun lain.',
            'phone.regex' => 'Format nomor WhatsApp tidak valid.',
            'avatar.image' => 'File foto profil harus berupa gambar.',
            'avatar.mimes' => 'Format foto profil harus JPG, PNG, atau WEBP.',
            'avatar.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $avatarPath = $user->avatar_path;
        if ($request->hasFile('avatar')) {
            if ($avatarPath && Storage::disk('local')->exists($avatarPath)) {
                Storage::disk('local')->delete($avatarPath);
            }
            $avatarPath = $compressor->storeAvatar($request->file('avatar'));
        }

        $user->forceFill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?: null,
            'avatar_path' => $avatarPath,
        ])->save();

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function deleteAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->avatar_path && Storage::disk('local')->exists($user->avatar_path)) {
            Storage::disk('local')->delete($user->avatar_path);
        }

        $user->forceFill(['avatar_path' => null])->save();

        return back()->with('success', 'Foto profil berhasil dihapus.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak cocok.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak sama.',
        ]);

        $user->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        return back()->with('success', 'Kata sandi berhasil diperbarui.');
    }

    public function avatar(User $user): BinaryFileResponse
    {
        abort_unless(filled($user->avatar_path) && Storage::disk('local')->exists($user->avatar_path), 404);

        $fullPath = Storage::disk('local')->path($user->avatar_path);
        $mimeType = Storage::disk('local')->mimeType($user->avatar_path) ?: 'image/jpeg';

        return response()->file($fullPath, [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}