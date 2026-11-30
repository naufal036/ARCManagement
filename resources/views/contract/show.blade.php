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
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-[#2563EB]">Kontrak & legal</p>
                <h2 class="text-2xl font-bold text-[#0A2342]">Detail Kontrak</h2>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('contract.index') }}" class="rounded-xl border border-[#D7E0EA] bg-white px-4 py-2 text-sm font-semibold text-[#43546A] transition hover:bg-[#F8FAFC]">
                    Kembali
                </a>
                <a href="{{ route('contract.edit', $contract) }}" class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                    Ubah Kontrak
                </a>
            </div>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6">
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

        <section class="rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-sm">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-[#F1F5F9] pb-4">
                <div>
                    <h3 class="text-base font-bold text-[#0A2342]">Informasi Kontrak</h3>
                    <p class="text-xs text-[#64748B]">Rincian dokumen kontrak dan periode pelaksanaan.</p>
                </div>
                <form action="{{ route('contract.destroy', $contract) }}" method="POST"
                    onsubmit="return confirm('Yakin ingin menghapus kontrak ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-100">
                        Hapus kontrak
                    </button>
                </form>
            </div>

            <dl class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Nomor Kontrak</dt>
                    <dd class="mt-1 text-sm font-bold text-[#0A2342]">{{ $contract->contract_number }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Nama Kontrak</dt>
                    <dd class="mt-1 text-sm font-medium text-[#0A2342]">{{ $contract->contract_name }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Proyek</dt>
                    <dd class="mt-1 text-sm text-[#43546A]">{{ $contract->proyek?->nama_proyek ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Tanggal Kontrak</dt>
                    <dd class="mt-1 text-sm text-[#43546A]">{{ $contract->contract_date->format('d M Y') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Periode</dt>
                    <dd class="mt-1 text-sm text-[#43546A]">{{ $contract->start_date->format('d M Y') }} – {{ $contract->end_date->format('d M Y') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Nilai</dt>
                    <dd class="mt-1 text-sm font-semibold text-[#0A2342]">Rp {{ number_format((float) $contract->contract_value, 0, ',', '.') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Status</dt>
                    <dd class="mt-1">
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusStyles[$contract->status] ?? 'bg-slate-100 text-slate-700' }}">
                            {{ $statusLabels[$contract->status] ?? ucfirst($contract->status) }}
                        </span>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">File Kontrak</dt>
                    <dd class="mt-1 text-sm">
                        @if ($contract->file_path)
                            <a class="font-semibold text-[#2563EB] hover:underline" href="{{ route('contract.file.download', $contract) }}">{{ $contract->file_name }}</a>
                        @else
                            <span class="text-[#64748B]">-</span>
                        @endif
                    </dd>
                </div>
            </dl>
        </section>

        <section class="rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-sm">
            <div class="mb-5 border-b border-[#F1F5F9] pb-4">
                <h3 class="text-base font-bold text-[#0A2342]">Tambah Addendum</h3>
                <p class="text-xs text-[#64748B]">Catat perubahan nilai atau perpanjangan masa berlaku kontrak.</p>
            </div>

            <form action="{{ route('contract.addendums.store', $contract) }}" method="POST" enctype="multipart/form-data" class="grid gap-4 md:grid-cols-2">
                @csrf
                <div>
                    <label for="addendum_number" class="mb-1.5 block text-xs font-semibold text-[#43546A]">Nomor addendum</label>
                    <input id="addendum_number" name="addendum_number" value="{{ old('addendum_number') }}" required class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                    @error('addendum_number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="addendum_date" class="mb-1.5 block text-xs font-semibold text-[#43546A]">Tanggal addendum</label>
                    <input id="addendum_date" name="addendum_date" type="date" value="{{ old('addendum_date') }}" required class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                    @error('addendum_date') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[#43546A]">Nilai sebelum</label>
                    <input value="{{ number_format((float) $contract->contract_value, 2, '.', '') }}" disabled class="w-full rounded-xl border-[#D7E0EA] bg-[#F8FAFC] text-sm text-[#64748B]">
                    <p class="mt-1 text-xs text-[#64748B]">Diambil dari nilai kontrak saat ini.</p>
                </div>
                <div>
                    <label for="value_after" class="mb-1.5 block text-xs font-semibold text-[#43546A]">Nilai sesudah</label>
                    <input id="value_after" name="value_after" type="number" min="0" step="0.01" value="{{ old('value_after') }}" required class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                    @error('value_after') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="new_end_date" class="mb-1.5 block text-xs font-semibold text-[#43546A]">Tanggal selesai baru (opsional)</label>
                    <input id="new_end_date" name="new_end_date" type="date" value="{{ old('new_end_date') }}" class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                    @error('new_end_date') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="file_addendum" class="mb-1.5 block text-xs font-semibold text-[#43546A]">File addendum (PDF, maks. 5 MB)</label>
                    <input id="file_addendum" name="file_addendum" type="file" accept="application/pdf" class="w-full rounded-xl border border-[#D7E0EA] p-2 text-sm text-[#43546A]">
                    @error('file_addendum') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2">
                    <label for="description" class="mb-1.5 block text-xs font-semibold text-[#43546A]">Keterangan</label>
                    <textarea id="description" name="description" rows="2" class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">{{ old('description') }}</textarea>
                    @error('description') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="flex justify-end border-t border-[#F1F5F9] pt-4 md:col-span-2">
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                        Simpan Addendum
                    </button>
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-sm">
            <div class="mb-5 border-b border-[#F1F5F9] pb-4">
                <h3 class="text-base font-bold text-[#0A2342]">Riwayat Addendum</h3>
                <p class="text-xs text-[#64748B]">Daftar perubahan kontrak yang telah tercatat.</p>
            </div>

            <div class="space-y-4">
                @forelse ($contract->contractAddendums as $addendum)
                    <details class="rounded-xl border border-[#E3E8EF] bg-[#F8FAFC] p-4">
                        <summary class="cursor-pointer text-sm font-semibold text-[#0A2342]">
                            {{ $addendum->addendum_number }} — {{ $addendum->addendum_date->format('d M Y') }}
                        </summary>
                        <div class="mt-4 space-y-3 border-t border-[#E3E8EF] pt-4 text-sm text-[#43546A]">
                            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                <p><span class="block text-xs font-semibold text-[#64748B]">Nilai sebelum</span> Rp {{ number_format((float) $addendum->value_before, 0, ',', '.') }}</p>
                                <p><span class="block text-xs font-semibold text-[#64748B]">Nilai sesudah</span> Rp {{ number_format((float) $addendum->value_after, 0, ',', '.') }}</p>
                                <p><span class="block text-xs font-semibold text-[#64748B]">Tanggal selesai baru</span> {{ $addendum->new_end_date?->format('d M Y') ?? '-' }}</p>
                                <p><span class="block text-xs font-semibold text-[#64748B]">Keterangan</span> {{ $addendum->description ?: '-' }}</p>
                            </div>
                            @if ($addendum->file_path)
                                <p><a class="text-xs font-semibold text-[#2563EB] hover:underline" href="{{ route('contract.addendums.file.download', [$contract, $addendum]) }}">{{ $addendum->file_name }}</a></p>
                            @endif

                            <form action="{{ route('contract.addendums.update', [$contract, $addendum]) }}" method="POST" enctype="multipart/form-data" class="grid gap-4 rounded-xl border border-[#E3E8EF] bg-white p-4 md:grid-cols-2">
                                @csrf
                                @method('PUT')
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-[#43546A]">Nomor addendum</label>
                                    <input name="addendum_number" value="{{ old('addendum_number', $addendum->addendum_number) }}" required class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                                    @error('addendum_number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-[#43546A]">Tanggal addendum</label>
                                    <input name="addendum_date" type="date" value="{{ old('addendum_date', $addendum->addendum_date->format('Y-m-d')) }}" required class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                                    @error('addendum_date') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-[#43546A]">Nilai sebelum (otomatis)</label>
                                    <input value="{{ number_format((float) $contract->contract_value, 2, '.', '') }}" disabled class="w-full rounded-xl border-[#D7E0EA] bg-[#F8FAFC] text-sm text-[#64748B]">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-[#43546A]">Nilai sesudah</label>
                                    <input name="value_after" type="number" min="0" step="0.01" value="{{ old('value_after', $addendum->value_after) }}" required class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                                    @error('value_after') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-[#43546A]">Tanggal selesai baru</label>
                                    <input name="new_end_date" type="date" value="{{ old('new_end_date', $addendum->new_end_date?->format('Y-m-d')) }}" class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                                    @error('new_end_date') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-[#43546A]">Ganti file addendum (PDF, maks. 5 MB)</label>
                                    <input name="file_addendum" type="file" accept="application/pdf" class="w-full rounded-xl border border-[#D7E0EA] p-2 text-sm text-[#43546A]">
                                    @error('file_addendum') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div class="md:col-span-2">
                                    <label class="mb-1 block text-xs font-semibold text-[#43546A]">Keterangan</label>
                                    <textarea name="description" rows="2" class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">{{ old('description', $addendum->description) }}</textarea>
                                    @error('description') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#F1F5F9] pt-3 md:col-span-2">
                                    <button type="submit" form="delete-addendum-{{ $addendum->id }}" class="text-xs font-semibold text-red-600 hover:underline"
                                        onclick="return confirm('Yakin ingin menghapus addendum ini?')">
                                        Hapus Addendum
                                    </button>
                                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                                        Perbarui Addendum
                                    </button>
                                </div>
                            </form>

                            <form id="delete-addendum-{{ $addendum->id }}" action="{{ route('contract.addendums.destroy', [$contract, $addendum]) }}" method="POST" class="hidden">
                                @csrf
                                @method('DELETE')
                            </form>
                        </div>
                    </details>
                @empty
                    <p class="rounded-xl border border-dashed border-[#CBD5E1] p-6 text-center text-sm text-[#64748B]">Belum ada addendum untuk kontrak ini.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-app-layout>
