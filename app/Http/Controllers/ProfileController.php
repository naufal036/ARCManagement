<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information and optional password.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $hasPhone = User::databaseHasColumn('phone');

        if ($request->filled('email')) {
            $request->merge([
                'email' => strtolower(trim($request->email)),
            ]);
        }

        $validationRules = [
            'name' => ['required', 'string', 'max:255'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'jenis_kelamin' => ['nullable', 'in:Laki-Laki,Perempuan'],
            'keahlian' => ['nullable', 'string', 'max:2000'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'required_with:current_password', 'confirmed', Password::defaults()],
        ];
        if ($hasPhone) {
            $validationRules['phone'] = ['nullable', 'string', 'max:20', 'regex:/^[0-9+()\\- .]{7,20}$/'];
        }
        $validated = $request->validate($validationRules);

        $user->name = $validated['name'];
        if (array_key_exists('tempat_lahir', $validated)) {
            $user->tempat_lahir = $validated['tempat_lahir'];
            $user->tanggal_lahir = $validated['tanggal_lahir'] ?? null;
        }
        $user->email = $validated['email'];
        if ($hasPhone) {
            $user->phone = $validated['phone'] ?? null;
        }
        if (User::databaseHasColumn('locale')) {
            $user->locale = 'id';
        }
        if (array_key_exists('jabatan', $validated)) {
            $user->jabatan = $validated['jabatan'];
            $user->jenis_kelamin = $validated['jenis_kelamin'] ?? null;
            $user->keahlian = $validated['keahlian'] ?? null;
        }

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        if ($request->hasFile('avatar')) {
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }

            $path = $request->file('avatar')->store('avatars', 'public');
            $user->avatar = $path;
        }

        if ($request->filled('password')) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        ActivityLog::record('Update Profil', 'Memperbarui data profil atau kata sandi.', $user);

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function updateLocale(Request $request): RedirectResponse
    {
        $supportedLocales = config('localization.supported', ['id', 'en']);
        $validated = $request->validate([
            'locale' => ['required', Rule::in($supportedLocales)],
        ]);

        $user = $request->user();
        if (User::databaseHasColumn('locale')) {
            $user->forceFill(['locale' => $validated['locale']])->save();
        }

        return Redirect::route('profile.edit')->with('status', 'locale-updated');
    }

    public function removeAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->forceFill(['avatar' => null])->save();
        ActivityLog::record('Hapus Foto Profil', 'Menghapus foto profil sendiri.', $user);

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        $hasStatus = User::databaseHasColumn('status');

        if ($hasStatus && $user->role?->name === 'Admin'
            && User::query()
                ->where('status', 'active')
                ->whereHas('role', fn ($query) => $query->where('nama_role', 'Admin'))
                ->count() <= 1) {
            return Redirect::route('profile.edit')
                ->withErrors(['profile' => 'Admin aktif terakhir tidak dapat menghapus akunnya sendiri.']);
        }

        Auth::logout();

        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
