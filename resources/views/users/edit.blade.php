<x-app-layout>
    @php
        $isSelf = Auth::id() === $user->id;
        $isFellowAdmin = !$isSelf && $user->role && $user->role->name === 'Admin';
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-[#2563EB]">Manajemen pengguna</p>
                <h2 class="text-2xl font-bold text-[#0A2342]">Edit Pengguna</h2>
            </div>
            <a href="{{ route('users.index') }}" class="rounded-xl border border-[#D7E0EA] bg-white px-4 py-2 text-sm font-semibold text-[#43546A] transition hover:bg-[#F8FAFC]">
                Kembali
            </a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-4xl space-y-6 px-4 py-6 sm:px-6">
        <nav class="text-sm text-[#64748B]">
            <a href="{{ route('dashboard') }}" class="transition hover:text-[#0A2342]">Dashboard</a>
            <span class="mx-2">&gt;</span>
            <a href="{{ route('users.index') }}" class="transition hover:text-[#0A2342]">Manajemen Pengguna</a>
            <span class="mx-2">&gt;</span>
            <span class="font-semibold text-[#0A2342]">Edit Pengguna</span>
        </nav>

        @if (session('status') === 'profile-updated' || session('status') === 'password-updated')
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                Perubahan berhasil disimpan!
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-700">
                <ul class="list-inside list-disc text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($isSelf)
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                Anda tidak dapat mengubah data akun Anda sendiri di sini. Silakan gunakan menu <strong>Profil</strong> di pojok kanan atas.
            </div>
        @elseif ($isFellowAdmin)
            <div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                Untuk sesama akun <strong>Admin</strong>, Anda hanya diizinkan mengubah <strong>Status Akun (Aktif / Nonaktif)</strong>.
            </div>
        @endif

        <div class="rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-sm">
            <div class="mb-6 border-b border-[#E3E8EF] pb-4">
                <h3 class="text-lg font-bold text-[#0A2342]">Data Pribadi</h3>
                <p class="mt-1 text-sm text-[#64748B]">Informasi akun, hak akses, dan status pengguna.</p>
            </div>

            <form method="POST" action="{{ route('users.update', $user->id) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="flex flex-col items-start gap-6 border-b border-[#E3E8EF] pb-6 sm:flex-row">
                    <div class="relative flex h-36 w-28 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-[#D7E0EA] bg-slate-100">
                        @if ($user->avatar)
                            <img id="avatarPreview" src="{{ asset('storage/' . $user->avatar) }}" alt="Foto Profil" class="h-full w-full object-cover">
                        @else
                            <div id="avatarInitials" class="text-3xl font-bold text-[#0A2342]">
                                {{ strtoupper(substr($user->name, 0, 2)) }}
                            </div>
                            <img id="avatarPreview" src="" alt="Preview" class="hidden h-full w-full object-cover">
                        @endif

                        @if (!$isSelf && !$isFellowAdmin)
                            <label for="avatarInput" class="absolute inset-x-0 bottom-0 cursor-pointer bg-[#0A2342]/85 py-1.5 text-center text-xs font-medium text-white transition hover:bg-[#0A2342]">
                                Edit Foto
                            </label>
                            <input type="file" name="avatar" id="avatarInput" accept="image/*" class="hidden" onchange="previewAvatar(event)">
                        @endif
                    </div>

                    <div class="space-y-1.5">
                        <h4 class="text-lg font-bold uppercase text-[#0A2342]">{{ $user->name }}</h4>
                        <p class="text-sm text-[#64748B]">Role: <span class="font-semibold text-[#0A2342]">{{ $user->role?->name ?? 'Pengguna' }}</span></p>
                        <p class="text-sm text-[#64748B]">Email: <span class="text-[#0A2342]">{{ $user->email }}</span></p>
                        <p class="text-sm text-[#64748B]">Telepon: <span class="text-[#0A2342]">{{ $user->phone ?? '-' }}</span></p>
                        <div class="pt-1">
                            <span class="inline-block rounded-full border px-3 py-0.5 text-xs font-medium {{ $user->status === 'active' ? 'border-emerald-500 bg-emerald-50 text-emerald-700' : 'border-red-500 bg-red-50 text-red-700' }}">
                                {{ $user->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="name" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Nama Lengkap</label>
                        <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}"
                            {{ $isSelf || $isFellowAdmin ? 'readonly' : 'required' }}
                            class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB] {{ $isSelf || $isFellowAdmin ? 'cursor-not-allowed bg-[#F8FAFC] text-[#64748B]' : '' }}">
                    </div>

                    <div>
                        <label for="phone" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Nomor Telepon</label>
                        <input type="text" name="phone" id="phone" value="{{ old('phone', $user->phone) }}"
                            placeholder="Contoh: 081234567890" {{ $isSelf || $isFellowAdmin ? 'readonly' : '' }}
                            class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB] {{ $isSelf || $isFellowAdmin ? 'cursor-not-allowed bg-[#F8FAFC] text-[#64748B]' : '' }}">
                    </div>

                    <div class="md:col-span-2">
                        <label for="email" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Alamat Email</label>
                        <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}"
                            {{ $isSelf || $isFellowAdmin ? 'readonly' : 'required' }}
                            class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB] {{ $isSelf || $isFellowAdmin ? 'cursor-not-allowed bg-[#F8FAFC] text-[#64748B]' : '' }}">
                    </div>

                    <div>
                        <label for="role_id" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Role Akses</label>
                        @if ($isSelf || $isFellowAdmin)
                            <input type="hidden" name="role_id" value="{{ $user->role_id }}">
                            <select disabled class="w-full cursor-not-allowed rounded-xl border-[#D7E0EA] bg-[#F8FAFC] text-sm text-[#64748B] shadow-sm">
                                @foreach ($roles as $role)
                                    <option value="{{ $role->id }}" {{ $user->role_id == $role->id ? 'selected' : '' }}>
                                        {{ $role->name }}
                                    </option>
                                @endforeach
                            </select>
                        @else
                            <select name="role_id" id="role_id"
                                class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]"
                                required>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->id }}" {{ old('role_id', $user->role_id) == $role->id ? 'selected' : '' }}>
                                        {{ $role->name }}
                                    </option>
                                @endforeach
                            </select>
                        @endif
                    </div>

                    <div>
                        <label for="status" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Status Akun</label>
                        <select name="status" id="status" {{ $isSelf ? 'disabled' : 'required' }}
                            class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB] {{ $isSelf ? 'cursor-not-allowed bg-[#F8FAFC] text-[#64748B]' : '' }}">
                            <option value="active" {{ old('status', $user->status) === 'active' ? 'selected' : '' }}>Aktif</option>
                            <option value="inactive" {{ old('status', $user->status) === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                    </div>

                    @if (!$isSelf && !$isFellowAdmin)
                        <div class="md:col-span-2">
                            <label for="password" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Password Baru (Opsional)</label>
                            <div class="relative flex items-center">
                                <input type="password" name="password" id="password"
                                    class="w-full rounded-xl border-[#D7E0EA] pr-10 text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                                <button type="button" onclick="togglePassword()"
                                    class="absolute right-3 text-[#64748B] hover:text-[#0A2342] focus:outline-none" aria-label="Tampilkan password">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                </button>
                            </div>
                            <p class="mt-1 text-xs text-[#64748B]">Kosongkan jika tidak ingin mengubah password.</p>
                        </div>
                    @endif
                </div>

                <div class="mt-6 flex items-center justify-end gap-3 border-t border-[#F1F5F9] pt-5">
                    <a href="{{ route('users.index') }}" class="rounded-xl border border-[#D7E0EA] bg-white px-4 py-2.5 text-sm font-semibold text-[#43546A] transition hover:bg-[#F8FAFC]">
                        Batal
                    </a>
                    @if (!$isSelf)
                        <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                            Perbarui Pengguna
                        </button>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <script>
        function previewAvatar(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('avatarPreview');
                    const initials = document.getElementById('avatarInitials');
                    preview.src = e.target.result;
                    preview.classList.remove('hidden');
                    if (initials) initials.classList.add('hidden');
                };
                reader.readAsDataURL(file);
            }
        }

        function togglePassword() {
            let pwdInput = document.getElementById("password");
            if (pwdInput) {
                pwdInput.type = (pwdInput.type === "password") ? "text" : "password";
            }
        }
    </script>
</x-app-layout>
