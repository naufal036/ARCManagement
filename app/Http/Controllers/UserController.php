<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('role')->get();

        return view('users.index', compact('users'));
    }

    public function create()
    {
        $roles = Role::all();

        return view('users.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $hasPhone = User::databaseHasColumn('phone');
        $hasStatus = User::databaseHasColumn('status');

        if ($request->filled('email')) {
            $request->merge([
                'email' => strtolower(trim($request->email)),
            ]);
        }

        $validationRules = [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role_id' => 'required|exists:roles,id',
        ];
        if ($hasPhone) {
            $validationRules['phone'] = 'nullable|string|max:20';
        }
        if ($hasStatus) {
            $validationRules['status'] = 'required|in:active,inactive';
        }
        $validated = $request->validate($validationRules);

        $userData = [
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role_id' => $request->role_id,
            'email_verified_at' => now(),
        ];
        if ($hasPhone) {
            $userData['phone'] = $validated['phone'] ?? null;
        }
        if ($hasStatus) {
            $userData['status'] = $validated['status'];
        }
        $newUser = User::create($userData);

        ActivityLog::record(
            'Tambah Pengguna',
            'Menambahkan akun pengguna baru: '.$newUser->name.' ('.$newUser->email.').',
            $newUser
        );

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil ditambahkan!');
    }

    public function edit(User $user)
    {
        $roles = Role::all();

        return view('users.edit', compact('user', 'roles'));
    }

    public function update(Request $request, User $user)
    {
        $hasPhone = User::databaseHasColumn('phone');
        $hasStatus = User::databaseHasColumn('status');

        // Admin tidak boleh mengubah datanya sendiri dari menu Manajemen Pengguna
        if (Auth::id() === $user->id) {
            return back()->withErrors('Anda tidak dapat mengubah data Anda sendiri dari halaman ini.')->withInput();
        }

        if ($request->filled('email')) {
            $request->merge([
                'email' => strtolower(trim($request->email)),
            ]);
        }

        // Sesama Admin hanya boleh diubah statusnya (aktif/nonaktif)
        if ($user->role && $user->role->name === 'Admin') {
            if (! $hasStatus) {
                return back()->withErrors('Kolom status pengguna belum tersedia pada schema database.')->withInput();
            }

            $request->validate([
                'status' => 'required|in:active,inactive',
            ]);

            if (
                $request->name != $user->name ||
                $request->email != $user->email ||
                ($hasPhone && $request->phone != $user->phone) ||
                $request->role_id != $user->role_id ||
                $request->filled('password') ||
                $request->hasFile('avatar')
            ) {
                return back()->withErrors('Anda hanya diizinkan mengubah Status (Aktif/Nonaktif) untuk sesama Admin.')->withInput();
            }

            if ($request->status === 'inactive' && $user->status === 'active' && User::query()
                ->where('status', 'active')
                ->whereHas('role', fn ($query) => $query->where('nama_role', 'Admin'))
                ->count() <= 1) {
                return back()->withErrors('Admin aktif terakhir tidak dapat dinonaktifkan.')->withInput();
            }

            $user->update([
                'status' => $request->status,
            ]);

            // 2. Log sebelum return redirect pertama
            ActivityLog::record(
                'Update Pengguna',
                'Memperbarui data atau status akun pengguna: '.$user->name.'.',
                $user
            );

            return redirect()->route('users.index')->with('success', 'Status Admin berhasil diperbarui!');
        }

        // Role di bawah Admin (Manajer, Karyawan) bisa diubah seluruh datanya
        $validationRules = [
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role_id' => 'required|exists:roles,id',
            'password' => 'nullable|string|min:8',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ];
        if ($hasPhone) {
            $validationRules['phone'] = 'nullable|string|max:20';
        }
        if ($hasStatus) {
            $validationRules['status'] = 'required|in:active,inactive';
        }
        $validated = $request->validate($validationRules);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'role_id' => $request->role_id,
        ];
        if ($hasPhone) {
            $data['phone'] = $validated['phone'] ?? null;
        }
        if ($hasStatus) {
            $data['status'] = $validated['status'];
        }

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        if ($request->hasFile('avatar')) {
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update($data);

        // 3. Log sebelum return redirect kedua
        ActivityLog::record(
            'Update Pengguna',
            'Memperbarui data atau status akun pengguna: '.$user->name.'.',
            $user
        );

        return redirect()->route('users.index')->with('success', 'Data pengguna berhasil diperbarui!');
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_if(Auth::id() === $user->id, 403, 'Anda tidak dapat menghapus akun sendiri.');

        $isAdmin = $user->role?->name === 'Admin';
        if ($isAdmin && User::databaseHasColumn('status') && User::query()
            ->where('status', 'active')
            ->whereHas('role', fn ($query) => $query->where('nama_role', 'Admin'))
            ->count() <= 1) {
            return back()->withErrors('Admin aktif terakhir tidak dapat dihapus.');
        }

        $avatar = $user->avatar;
        DB::transaction(function () use ($user): void {
            ActivityLog::record('Hapus Pengguna', 'Menghapus akun pengguna: '.$user->name.'.', $user);
            $user->delete();
        });

        if ($avatar && Storage::disk('public')->exists($avatar)) {
            Storage::disk('public')->delete($avatar);
        }

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil dihapus.');
    }
}
