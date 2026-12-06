<x-app-layout>
    @php
        $statusLabels = [
            'active' => 'Aktif',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            'expired' => 'Kedaluwarsa',
            'draft' => 'Draf',
        ];

        $statusStyles = [
            'active' => 'bg-emerald-100 text-emerald-700',
            'completed' => 'bg-blue-100 text-blue-700',
            'cancelled' => 'bg-red-100 text-red-700',
            'expired' => 'bg-amber-100 text-amber-700',
            'draft' => 'bg-slate-100 text-slate-700',
        ];
    @endphp

    <x-slot name="header">
        @if (! $selectedProject)
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-[#2563EB]">Kontrak &amp; legal</p>
                <h2 class="text-2xl font-bold text-[#0A2342]">Daftar Kontrak Proyek</h2>
            </div>
            @can('create', \App\Models\Contract::class)
                <a href="{{ route('contract.create') }}" class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                    Tambah Kontrak
                </a>
            @endcan
        </div>
        @endif
    </x-slot>

    <div class="space-y-6 px-4 py-6 sm:px-6">
        @if ($selectedProject)
            <x-project-identity-header :proyek="$selectedProject" active-tab="contracts" />
            @can('create', \App\Models\Contract::class)
                <div class="flex justify-end"><a href="{{ route('contract.create', ['project_id' => $selectedProject->id]) }}" class="arc-button arc-button--primary">Tambah Kontrak</a></div>
            @endcan
        @endif
        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ session('error') }}
            </div>
        @endif

        <!-- Kartu Ringkasan Kontrak & Addendum (Database VIEW `vw_rekap_kontrak_addendum` + Stored Function `fn_hitung_nilai_kontrak_akhir`) -->
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Total Nilai Kontrak Awal</p>
                <p class="mt-2 text-2xl font-bold text-[#0A2342]">
                    Rp {{ number_format((float) ($ringkasanKontrak->total_awal ?? 0), 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-[#64748B]">Dari {{ number_format((int) ($ringkasanKontrak->total_kontrak ?? 0)) }} kontrak terdaftar</p>
            </div>
            <div class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Total Tambahan Addendum</p>
                <p class="mt-2 text-2xl font-bold text-[#2563EB]">
                    + Rp {{ number_format((float) ($ringkasanKontrak->total_addendum ?? 0), 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-[#64748B]">Akumulasi selisih addendum kontrak</p>
            </div>
            <div class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Total Nilai Kontrak Akhir</p>
                <p class="mt-2 text-2xl font-bold text-emerald-700">
                    Rp {{ number_format((float) ($ringkasanKontrak->total_akhir ?? 0), 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-[#64748B]">Nilai efektif setelah penyesuaian addendum</p>
            </div>
        </div>

        <div class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm">
            <form method="GET" action="{{ route('contract.index') }}" class="flex flex-wrap items-center gap-3">
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari nomor, nama, atau proyek"
                    class="min-w-[240px] flex-1 rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB] sm:max-w-sm">
                <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                    Cari
                </button>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl border border-[#E3E8EF] bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E3E8EF] text-sm">
                    <thead class="bg-[#F8FAFC] text-xs font-semibold uppercase tracking-wider text-[#64748B]">
                        <tr>
                            <th class="px-5 py-3.5 text-left">Nomor Kontrak</th>
                            <th class="px-5 py-3.5 text-left">Proyek</th>
                            <th class="px-5 py-3.5 text-left">Tanggal &amp; Selesai Efektif</th>
                            <th class="px-5 py-3.5 text-left">Nilai Awal</th>
                            <th class="px-5 py-3.5 text-left">Nilai Akhir &amp; Addendum</th>
                            <th class="px-5 py-3.5 text-left">Status</th>
                            <th class="px-5 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E3E8EF] bg-white">
                        @forelse ($contracts as $contract)
                            @php
                                $rekap = $rekapPerKontrak->get($contract->id);
                                $jumlahAddendum = (int) ($rekap->jumlah_addendum ?? 0);
                                $nilaiAkhir = (float) ($rekap->nilai_akhir_fungsi ?? $contract->contract_value);
                            @endphp
                            <tr class="transition hover:bg-[#F8FAFC]">
                                <td class="px-5 py-4">
                                    <div class="font-semibold text-[#0A2342]">{{ $contract->contract_number }}</div>
                                    <div class="text-xs text-[#64748B]">{{ $contract->contract_name }}</div>
                                </td>
                                <td class="px-5 py-4 text-[#43546A]">{{ $contract->proyek?->nama_proyek ?? '-' }}</td>
                                <td class="px-5 py-4 text-[#43546A]">
                                    <div>{{ $contract->contract_date->format('d M Y') }}</div>
                                    @if ($rekap && $rekap->tanggal_selesai_efektif)
                                        <div class="text-xs text-[#64748B]">
                                            Selesai: {{ \Illuminate\Support\Carbon::parse($rekap->tanggal_selesai_efektif)->format('d M Y') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-[#43546A]">
                                    Rp {{ number_format((float) $contract->contract_value, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="font-semibold text-[#0A2342]">Rp {{ number_format($nilaiAkhir, 0, ',', '.') }}</div>
                                    @if ($jumlahAddendum > 0)
                                        <span class="mt-0.5 inline-flex items-center rounded-full bg-blue-50 px-2 py-0.5 text-[11px] font-medium text-[#2563EB]">
                                            {{ $jumlahAddendum }} Addendum (+Rp {{ number_format((float) $rekap->total_nilai_tambahan, 0, ',', '.') }})
                                        </span>
                                    @else
                                        <span class="text-xs text-[#8A97A8]">Belum ada addendum</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusStyles[$contract->status] ?? 'bg-slate-100 text-slate-700' }}">
                                        {{ $statusLabels[$contract->status] ?? ucfirst($contract->status) }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <div class="inline-flex flex-wrap items-center justify-center gap-3 text-xs font-semibold">
                                        <a href="{{ route('contract.show', $contract) }}" class="text-[#2563EB] hover:underline">Detail</a>
                                        @can('update', $contract)
                                            <a href="{{ route('contract.edit', $contract) }}" class="text-indigo-600 hover:underline">Ubah</a>
                                        @endcan
                                        @can('delete', $contract)
                                            <form action="{{ route('contract.destroy', $contract) }}" method="POST" class="inline"
                                                onsubmit="return confirm('Yakin ingin menghapus kontrak ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-sm text-[#64748B]">
                                    Belum ada data kontrak.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($contracts->hasPages())
                <div class="border-t border-[#E3E8EF] px-5 py-4">
                    {{ $contracts->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
