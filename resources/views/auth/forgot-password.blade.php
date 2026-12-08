<x-guest-layout>
    <div class="mb-7">
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#2864D9]">Pemulihan Akun</p>
        <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-[#142D50] sm:text-3xl">Lupa Kata Sandi?</h1>
        <p class="mt-2.5 text-sm leading-relaxed text-[#64748B]">
            Masukkan alamat email yang terdaftar pada akun ARC Management Anda. Kami akan mengirimkan tautan pengaturan ulang kata sandi ke email tersebut.
        </p>
    </div>

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-sm font-semibold text-[#142D50]">Alamat Email</label>
            <input id="email"
                   type="email"
                   name="email"
                   value="{{ old('email') }}"
                   placeholder="nama@perusahaan.com"
                   required
                   autofocus
                   autocomplete="email"
                   class="mt-1.5 block w-full rounded-xl border-[#D7E0EA] px-4 py-3 text-sm text-[#17243A] shadow-xs transition focus:border-[#2864D9] focus:ring-[#2864D9]/20">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="pt-1">
            <button type="submit"
                    class="inline-flex w-full items-center justify-center rounded-xl bg-[#142D50] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1D416D] focus:outline-none focus:ring-2 focus:ring-[#2864D9] focus:ring-offset-2">
                Kirim Tautan Reset Kata Sandi
            </button>
        </div>

        <div class="pt-2 text-center">
            <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#43546A] transition hover:text-[#142D50]">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M12 19l-7-7 7-7" />
                </svg>
                <span>Kembali ke halaman Masuk</span>
            </a>
        </div>
    </form>

    @if (session('reset_link_sent') || session('status'))
        <div role="dialog"
             aria-modal="true"
             aria-labelledby="reset-modal-title"
             class="fixed inset-0 z-50 flex items-center justify-center bg-[#0A2342]/60 p-4 backdrop-blur-xs">
            <div class="w-full max-w-md rounded-2xl border border-[#E2E8F0] bg-white p-6 text-center shadow-2xl sm:p-8">
                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 6 9 17l-5-5" />
                    </svg>
                </div>

                <h2 id="reset-modal-title" class="text-xl font-bold text-[#142D50]">
                    Permintaan Berhasil Terkirim
                </h2>

                <p class="mt-3 text-sm leading-relaxed text-[#43546A]">
                    Permintaan pengaturan ulang kata sandi Anda telah kami terima. Tautan untuk membuat kata sandi baru akan dikirimkan ke email
                    @if (session('reset_email'))
                        <strong class="font-semibold text-[#142D50]">{{ session('reset_email') }}</strong>
                    @else
                        Anda
                    @endif
                    dalam beberapa saat. Silakan periksa kotak masuk atau folder spam Anda.
                </p>

                <div class="mt-6">
                    <a href="{{ route('login') }}"
                       class="inline-flex w-full items-center justify-center rounded-xl bg-[#142D50] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1D416D] focus:outline-none focus:ring-2 focus:ring-[#2864D9] focus:ring-offset-2">
                        Oke
                    </a>
                </div>
            </div>
        </div>
    @endif
</x-guest-layout>
