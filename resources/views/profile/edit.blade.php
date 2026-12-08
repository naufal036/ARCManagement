<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-medium text-[#2563EB]">{{ __('Pengaturan akun') }}</p>
            <h2 class="text-2xl font-bold text-[#0A2342]">
                {{ __('Profil Pengguna') }}
            </h2>
        </div>
    </x-slot>

    <div x-data="{ profileModalOpen: {{ $errors->any() ? 'true' : 'false' }} }" class="mx-auto max-w-4xl space-y-6 px-4 py-6 sm:px-6">
        @if (session('status') === 'profile-updated' || session('status') === 'password-updated')
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                {{ __('Perubahan profil berhasil disimpan!') }}
            </div>
        @endif

        @if (session('status') === 'locale-updated')
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ __('ui.locale.saved') }}</div>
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

        <div x-show="profileModalOpen" x-cloak @keydown.escape.window="profileModalOpen = false" class="fixed inset-0 z-50 overflow-y-auto bg-[#0A2342]/60 p-4" role="dialog" aria-modal="true" aria-labelledby="profile-modal-title">
            <div class="mx-auto my-8 flex max-h-[calc(100vh-4rem)] max-w-4xl flex-col overflow-hidden rounded-3xl border border-[#E3E8EF] bg-white shadow-2xl">
                <div class="flex items-center justify-between gap-4 border-b border-[#F1F5F9] p-6 pb-4 sm:px-8">
                    <div>
                        <p class="text-sm font-medium text-[#2563EB]">{{ __('Profil pengguna ARCManagement') }}</p>
                        <h3 id="profile-modal-title" class="text-2xl font-bold text-[#0A2342]">{{ __('Lengkapi Data Diri') }}</h3>
                        <p class="mt-1 text-sm text-[#64748B]">{{ __('Lengkapi informasi pribadi Anda agar data pengguna ARCManagement tersimpan dengan lengkap.') }}</p>
                    </div>
                    <button type="button" @click="profileModalOpen = false" class="rounded-xl p-2 text-2xl leading-none text-[#64748B] transition hover:bg-[#F1F5F9] hover:text-[#0A2342]" aria-label="Tutup">&times;</button>
                </div>

                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="min-h-0 overflow-y-auto px-6 pb-6 pt-5 sm:px-8">
                    @csrf
                    @method('patch')
                    @if ($errors->any())
                        <div role="alert" class="mb-5 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                            <p class="font-semibold">Periksa kembali data yang diisi.</p>
                            <ul class="mt-1 list-inside list-disc">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="modal-name" class="block text-sm font-semibold text-[#43546A]">{{ __('Nama Lengkap') }}</label>
                            <input id="modal-name" name="name" value="{{ old('name', $user->name) }}" required class="mt-1 w-full rounded-xl border-[#D7DFE8] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                        </div>
                        <div>
                            <label for="modal-email" class="block text-sm font-semibold text-[#43546A]">{{ __('Alamat Email') }}</label>
                            <input id="modal-email" type="email" name="email" value="{{ old('email', $user->email) }}" required class="mt-1 w-full rounded-xl border-[#D7DFE8] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                        </div>
                        <div>
                            <label for="modal-phone" class="block text-sm font-semibold text-[#43546A]">{{ __('Nomor Telepon Aktif') }}</label>
                            <input id="modal-phone" name="phone" value="{{ old('phone', $user->phone) }}" inputmode="tel" class="mt-1 w-full rounded-xl border-[#D7DFE8] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                        </div>
                        <div>
                            <label for="modal-birth-place" class="block text-sm font-semibold text-[#43546A]">{{ __('Tempat Lahir') }}</label>
                            <input id="modal-birth-place" name="tempat_lahir" value="{{ old('tempat_lahir', $user->tempat_lahir) }}" class="mt-1 w-full rounded-xl border-[#D7DFE8] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                        </div>
                        <div>
                            <label for="modal-birth-date" class="block text-sm font-semibold text-[#43546A]">{{ __('Tanggal Lahir') }}</label>
                            <input id="modal-birth-date" type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', $user->tanggal_lahir?->format('Y-m-d')) }}" class="mt-1 w-full rounded-xl border-[#D7DFE8] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                        </div>
                        <div>
                            <label for="modal-jabatan" class="block text-sm font-semibold text-[#43546A]">{{ __('Jabatan') }}</label>
                            <input id="modal-jabatan" name="jabatan" value="{{ old('jabatan', $user->jabatan) }}" class="mt-1 w-full rounded-xl border-[#D7DFE8] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                        </div>
                        <div>
                            <label for="modal-gender" class="block text-sm font-semibold text-[#43546A]">{{ __('Jenis Kelamin') }}</label>
                            <select id="modal-gender" name="jenis_kelamin" class="mt-1 w-full rounded-xl border-[#D7DFE8] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                                <option value="">{{ __('Pilih') }}</option>
                                <option @selected(old('jenis_kelamin', $user->jenis_kelamin) === 'Laki-Laki')>Laki-Laki</option>
                                <option @selected(old('jenis_kelamin', $user->jenis_kelamin) === 'Perempuan')>Perempuan</option>
                            </select>
                        </div>
                        <div>
                            <label for="modal-avatar" class="block text-sm font-semibold text-[#43546A]">{{ __('Foto Profil') }}</label>
                            <input id="modal-avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="mt-1 w-full rounded-xl border border-[#D7DFE8] p-2 text-sm text-[#43546A]">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="modal-skills" class="block text-sm font-semibold text-[#43546A]">{{ __('Keahlian') }}</label>
                            <textarea id="modal-skills" name="keahlian" rows="4" class="mt-1 w-full rounded-xl border-[#D7DFE8] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">{{ old('keahlian', $user->keahlian) }}</textarea>
                        </div>
                    </div>

                    <div class="mt-6 flex flex-col-reverse justify-end gap-3 border-t border-[#E3E8EF] pt-5 sm:flex-row">
                        <button type="button" @click="profileModalOpen = false" class="rounded-xl border border-[#D7DFE8] bg-white px-5 py-2.5 text-sm font-semibold text-[#43546A] transition hover:bg-[#F8FAFC]">
                            {{ __('Batal') }}
                        </button>
                        <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                            {{ __('Simpan Perubahan') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-sm">
            <div class="mb-6 flex flex-col gap-4 border-b border-[#E3E8EF] pb-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-lg font-bold text-[#0A2342]">{{ __('Data Pribadi') }}</h3>
                    <p class="mt-1 text-sm text-[#64748B]">{{ __('Informasi akun dan data pribadi pengguna.') }}</p>
                </div>
                <button type="button" @click="profileModalOpen = true" class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                    {{ __('Lengkapi Data Diri') }}
                </button>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                @csrf
                @method('patch')

                <div class="flex flex-col items-start gap-6 border-b border-[#E3E8EF] pb-6 sm:flex-row">
                    <div class="relative flex h-36 w-28 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-[#D7E0EA] bg-slate-100">
                        @if ($user->avatar)
                            <img id="avatarPreview" src="{{ asset('storage/' . $user->avatar) }}" alt="Foto Profil" class="h-full w-full object-cover">
                        @else
                            <div id="avatarInitials" class="text-3xl font-bold text-[#0A2342]">
                                {{ strtoupper(substr($user->name, 0, 2)) }}
                            </div>
                            <img id="avatarPreview" src="" alt="Pratinjau" class="hidden h-full w-full object-cover">
                        @endif

                        <label for="avatarInput" class="absolute inset-x-0 bottom-0 cursor-pointer bg-[#0A2342]/85 py-1.5 text-center text-xs font-medium text-white transition hover:bg-[#0A2342]">
                            Ubah Foto
                        </label>
                        <input type="file" name="avatar" id="avatarInput" accept="image/*" class="hidden" onchange="previewAvatar(event)">
                        @if ($user->avatar)
                            <button type="submit" form="remove-avatar-form" class="absolute inset-x-0 -bottom-10 w-full text-xs font-semibold text-red-600 hover:text-red-800">Hapus Foto</button>
                        @endif
                    </div>

                    <div class="space-y-1.5">
                        <h4 class="text-lg font-bold uppercase text-[#0A2342]">{{ $user->name }}</h4>
                        <p class="text-sm text-[#64748B]">Hak Akses: <span class="font-semibold text-[#0A2342]">{{ $user->role->name ?? 'Pengguna' }}</span></p>
                        <p class="text-sm text-[#64748B]">Alamat Email: <span class="text-[#0A2342]">{{ $user->email }}</span></p>
                        <p class="text-sm text-[#64748B]">Telepon: <span class="text-[#0A2342]">{{ $user->phone ?? '-' }}</span></p>
                        <p class="text-sm text-[#64748B]">Tempat/Tanggal Lahir: <span class="text-[#0A2342]">{{ $user->tempat_lahir ?? '-' }}{{ $user->tanggal_lahir ? ', '.$user->tanggal_lahir->format('d M Y') : '' }}</span></p>
                        <p class="text-sm text-[#64748B]">Jabatan: <span class="text-[#0A2342]">{{ $user->jabatan ?? '-' }}</span></p>
                        <div class="pt-1">
                            <span class="inline-block rounded-full border px-3 py-0.5 text-xs font-medium {{ $user->status === 'active' ? 'border-emerald-500 bg-emerald-50 text-emerald-700' : 'border-red-500 bg-red-50 text-red-700' }}">
                                {{ $user->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="mt-6 grid grid-cols-1 gap-4 border-b border-[#E3E8EF] pb-8 md:grid-cols-2">
                    <div>
                        <label for="name" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Nama Lengkap</label>
                        <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}"
                            class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]" required>
                    </div>

                    <div>
                        <label for="phone" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Nomor Telepon</label>
                        <input type="text" name="phone" id="phone" value="{{ old('phone', $user->phone) }}" placeholder="Contoh: 081234567890"
                            class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                    </div>

                    <div class="md:col-span-2">
                        <label for="email" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Alamat Email</label>
                        <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}"
                            class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]" required>
                    </div>
                </div>

                <div id="update-password" class="mt-6">
                    <h3 class="text-lg font-bold text-[#0A2342]">Ganti Sandi</h3>
                    <p class="mb-4 mt-1 text-xs text-[#64748B]">Kosongkan kolom di bawah ini jika tidak ingin mengubah kata sandi.</p>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div>
                            <label for="current_password" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Sandi Saat Ini</label>
                            <div class="relative flex items-center">
                                <input type="password" name="current_password" id="current_password" autocomplete="off"
                                    class="w-full rounded-xl border-[#D7E0EA] pr-10 text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                                <button type="button" onclick="toggleFieldPassword('current_password')"
                                    class="absolute right-3 text-[#64748B] hover:text-[#0A2342] focus:outline-none" aria-label="Tampilkan sandi saat ini">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-4 w-4">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label for="password" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Sandi Baru</label>
                            <div class="relative flex items-center">
                                <input type="password" name="password" id="password" autocomplete="new-password"
                                    class="w-full rounded-xl border-[#D7E0EA] pr-10 text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                                <button type="button" onclick="toggleFieldPassword('password')"
                                    class="absolute right-3 text-[#64748B] hover:text-[#0A2342] focus:outline-none" aria-label="Tampilkan sandi baru">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-4 w-4">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label for="password_confirmation" class="mb-1.5 block text-sm font-semibold text-[#43546A]">Konfirmasi Sandi Baru</label>
                            <div class="relative flex items-center">
                                <input type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password"
                                    class="w-full rounded-xl border-[#D7E0EA] pr-10 text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                                <button type="button" onclick="toggleFieldPassword('password_confirmation')"
                                    class="absolute right-3 text-[#64748B] hover:text-[#0A2342] focus:outline-none" aria-label="Tampilkan konfirmasi sandi baru">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-4 w-4">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-8 flex justify-end border-t border-[#E3E8EF] pt-4">
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                        Simpan Perubahan
                    </button>
                </div>
            </form>

            @if ($user->avatar)
                <form id="remove-avatar-form" method="POST" action="{{ route('profile.avatar.destroy') }}" class="hidden">
                    @csrf
                    @method('DELETE')
                </form>
            @endif
        </div>

        <section class="rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-sm" aria-labelledby="language-preference-title">
            <div class="mb-5 border-b border-[#E3E8EF] pb-4">
                <h3 id="language-preference-title" class="text-lg font-bold text-[#0A2342]">{{ __('ui.locale.title') }}</h3>
                <p class="mt-1 text-sm text-[#64748B]">{{ __('ui.locale.description') }}</p>
            </div>
            <form method="POST" action="{{ route('profile.locale.update') }}" class="flex flex-col gap-4 sm:flex-row sm:items-end">
                @csrf
                @method('PATCH')
                <div class="flex-1">
                    <label for="locale" class="mb-1 block text-sm font-semibold text-[#43546A]">{{ __('ui.locale.label') }}</label>
                    <select id="locale" name="locale" class="w-full rounded-xl border-[#D7DFE8] text-sm text-[#0A2342] focus:border-[#2864D9] focus:ring-[#2864D9]">
                        <option value="id" @selected(old('locale', $user->locale ?? 'id') === 'id')>{{ __('ui.locale.indonesian') }}</option>
                        <option value="en" @selected(old('locale', $user->locale ?? 'id') === 'en')>{{ __('ui.locale.english') }}</option>
                    </select>
                </div>
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-[#142D50] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1D416D]">{{ __('ui.actions.save') }}</button>
            </form>
        </section>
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

        function toggleFieldPassword(fieldId) {
            const input = document.getElementById(fieldId);
            if (input) {
                input.type = (input.type === 'password') ? 'text' : 'password';
            }
        }
    </script>
</x-app-layout>
