<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-[#2563EB]">Manajemen pengguna</p>
                <h2 class="text-2xl font-bold text-[#0A2342]">Tambah Pengguna Baru</h2>
            </div>
            <a href="{{ route('users.index') }}" class="rounded-xl border border-[#D7E0EA] bg-white px-4 py-2 text-sm font-semibold text-[#43546A] transition hover:bg-[#F8FAFC]">
                Kembali
            </a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-2xl px-4 py-6 sm:px-6">
        <div class="rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-sm">
            @if ($errors->any())
                <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-700">
                    <ul class="list-inside list-disc text-sm">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('users.store') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="name" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Nama Lengkap</label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}"
                        class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]"
                        required>
                </div>

                <div>
                    <label for="email" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}"
                        class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]"
                        required>
                </div>

                <div>
                    <label for="phone" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Nomor Telepon</label>
                    <input type="text" name="phone" id="phone" value="{{ old('phone') }}"
                        placeholder="Contoh: 081234567890"
                        class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Password</label>
                    <div class="relative flex items-center">
                        <input type="password" name="password" id="password"
                            class="w-full rounded-xl border-[#D7E0EA] pr-10 text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]"
                            required>
                        <button type="button" onclick="togglePassword()"
                            class="absolute right-3 text-[#64748B] hover:text-[#0A2342] focus:outline-none" aria-label="Tampilkan password">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                        </button>
                    </div>
                    <p class="mt-1 text-xs text-[#64748B]">Password Minimal 8 Karakter</p>
                </div>

                <div>
                    <label for="role_id" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Role Akses</label>
                    <select name="role_id" id="role_id"
                        class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]"
                        required>
                        <option value="">-- Pilih Role --</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}" {{ old('role_id') == $role->id ? 'selected' : '' }}>
                                {{ $role->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Status Akun</label>
                    <select name="status" id="status"
                        class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]"
                        required>
                        <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-[#F1F5F9] pt-5">
                    <a href="{{ route('users.index') }}" class="rounded-xl border border-[#D7E0EA] bg-white px-4 py-2.5 text-sm font-semibold text-[#43546A] transition hover:bg-[#F8FAFC]">
                        Batal
                    </a>
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function togglePassword() {
            let pwdInput = document.getElementById("password");
            pwdInput.type = (pwdInput.type === "password") ? "text" : "password";
        }
    </script>
</x-app-layout>
