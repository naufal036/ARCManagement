@php
    $roleName = auth()->user()?->role?->name;
    $canManageChecklist = in_array($roleName, ['Admin', 'Direktur', 'Staff Administrasi'], true);
    $canDeleteChecklist = in_array($roleName, ['Admin', 'Staff Administrasi'], true);
    $statusLabels = [
        'not_started' => 'Belum Dikerjakan',
        'in_progress' => 'Sedang Dikerjakan',
        'completed' => 'Selesai',
    ];
@endphp

<section class="arc-panel overflow-hidden">
    @if (session('success'))
        <div role="status" class="border-b border-emerald-100 bg-emerald-50 px-5 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="border-b border-red-100 bg-red-50 px-5 py-3 text-sm text-red-800">{{ $errors->first() }}</div>
    @endif

    <div class="flex flex-col gap-4 border-b border-[#E2E7EF] p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
        <div>
            <p class="arc-eyebrow">Checklist pekerjaan</p>
            <h2 class="mt-1 text-xl font-bold text-[#142D50]">Pekerjaan Terjadwal</h2>
        </div>
        <button type="button" aria-expanded="false" aria-controls="checklist-create-form" onclick="const form = document.getElementById('checklist-create-form'); form.classList.toggle('hidden'); this.setAttribute('aria-expanded', String(!form.classList.contains('hidden')))" class="arc-button arc-button--primary">+ Tambah Checklist</button>
    </div>

    <div class="grid gap-3 p-5 sm:grid-cols-3 sm:p-6">
        <article class="rounded-xl border border-[#E2E7EF] bg-[#F8FAFC] p-4">
            <p class="text-xs font-medium text-[#68758A]">Selesai</p>
            <p class="mt-1 text-xl font-bold text-[#157347]">{{ $checklistStats['completed'] }}</p>
        </article>
        <article class="rounded-xl border border-[#E2E7EF] bg-[#F8FAFC] p-4">
            <p class="text-xs font-medium text-[#68758A]">Belum selesai</p>
            <p class="mt-1 text-xl font-bold text-[#142D50]">{{ $checklistStats['total'] - $checklistStats['completed'] }}</p>
        </article>
        <article class="rounded-xl border border-[#E2E7EF] bg-[#F8FAFC] p-4">
            <div class="flex items-center justify-between gap-3">
                <p class="text-xs font-medium text-[#68758A]">Progress penyelesaian</p>
                <p class="text-sm font-bold text-[#2864D9]">{{ number_format($checklistStats['percentage'], 2) }}%</p>
            </div>
            <div class="mt-3 h-2 overflow-hidden rounded-full bg-[#E2E7EF]">
                <div class="h-full rounded-full bg-[#2864D9]" style="width: {{ $checklistStats['percentage'] }}%"></div>
            </div>
            <p class="mt-2 text-xs text-[#68758A]">{{ $checklistStats['completed'] }} / {{ $checklistStats['total'] }} pekerjaan</p>
        </article>
    </div>

    <form id="checklist-create-form" method="POST" action="{{ route('checklist.store', $proyek) }}" class="hidden border-y border-[#E2E7EF] bg-[#F8FAFC] p-5 sm:p-6">
        @csrf
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label for="nama_kegiatan" class="block text-sm font-semibold text-[#142D50]">Nama pekerjaan <span class="text-red-600">*</span></label>
                <input id="nama_kegiatan" name="nama_kegiatan" required maxlength="255" value="{{ old('nama_kegiatan') }}" class="mt-1 min-h-11 w-full rounded-xl border-[#D7E0EA]">
            </div>
            <div>
                <label for="deadline" class="block text-sm font-semibold text-[#142D50]">Tanggal target</label>
                <input id="deadline" type="date" name="deadline" value="{{ old('deadline') }}" class="mt-1 min-h-11 w-full rounded-xl border-[#D7E0EA]">
            </div>
            <div>
                <label for="status" class="block text-sm font-semibold text-[#142D50]">Status</label>
                <select id="status" name="status" required class="mt-1 min-h-11 w-full rounded-xl border-[#D7E0EA]">
                    @foreach ($statusLabels as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', 'not_started') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="catatan" class="block text-sm font-semibold text-[#142D50]">Deskripsi</label>
                <textarea id="catatan" name="catatan" rows="2" maxlength="5000" class="mt-1 w-full rounded-xl border-[#D7E0EA]">{{ old('catatan') }}</textarea>
            </div>
        </div>
        <div class="mt-4 flex justify-end">
            <button type="submit" class="arc-button arc-button--primary">Simpan Checklist</button>
        </div>
    </form>

    <div class="divide-y divide-[#E2E7EF]">
        @forelse ($items as $item)
            @php
                $canEditItem = $canManageChecklist || (int) $item->user_id === (int) auth()->id();
                $status = $item->status ?: ($item->is_completed ? 'completed' : 'not_started');
            @endphp
            <article class="space-y-4 p-5 sm:p-6">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-semibold text-[#142D50]">{{ $item->nama_kegiatan }}</h3>
                            <span class="rounded-full bg-[#EAF1FF] px-2.5 py-1 text-xs font-semibold text-[#2864D9]">{{ $statusLabels[$status] ?? $statusLabels['not_started'] }}</span>
                        </div>
                        @if ($item->catatan)
                            <p class="mt-2 whitespace-pre-line text-sm text-[#68758A]">{{ $item->catatan }}</p>
                        @endif
                        <p class="mt-2 text-xs text-[#68758A]">
                            Target: {{ $item->deadline?->format('d M Y') ?? 'Belum ditentukan' }}
                            <span class="mx-1">·</span>
                            Dibuat oleh {{ $item->user?->name ?? 'Pengguna dihapus' }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('checklist.update', [$proyek, $item]) }}" class="flex items-center gap-2">
                            @csrf
                            @method('PUT')
                            <label class="sr-only" for="status-{{ $item->id }}">Ubah status {{ $item->nama_kegiatan }}</label>
                            <select id="status-{{ $item->id }}" name="status" class="min-h-10 rounded-lg border-[#D7E0EA] text-xs">
                                @foreach ($statusLabels as $value => $label)
                                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="rounded-lg border border-[#D7E0EA] px-3 py-2 text-xs font-semibold text-[#43546A]">Simpan Status</button>
                        </form>
                        @if ($canDeleteChecklist)
                            <form method="POST" action="{{ route('checklist.destroy', [$proyek, $item]) }}" onsubmit="return confirm('Hapus checklist ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50">Hapus</button>
                            </form>
                        @endif
                    </div>
                </div>
                @if ($canEditItem)
                    <details class="rounded-xl border border-[#E2E7EF] bg-[#F8FAFC]">
                        <summary class="cursor-pointer px-4 py-3 text-xs font-semibold text-[#43546A]">Edit checklist</summary>
                        <form method="POST" action="{{ route('checklist.update', [$proyek, $item]) }}" class="grid gap-3 border-t border-[#E2E7EF] p-4 md:grid-cols-2">
                            @csrf
                            @method('PUT')
                            <label class="text-xs font-semibold text-[#43546A]">Nama pekerjaan
                                <input name="nama_kegiatan" required maxlength="255" value="{{ $item->nama_kegiatan }}" class="mt-1 min-h-10 w-full rounded-lg border-[#D7E0EA] text-sm">
                            </label>
                            <label class="text-xs font-semibold text-[#43546A]">Tanggal target
                                <input type="date" name="deadline" value="{{ $item->deadline?->format('Y-m-d') }}" class="mt-1 min-h-10 w-full rounded-lg border-[#D7E0EA] text-sm">
                            </label>
                            <label class="text-xs font-semibold text-[#43546A]">Status
                                <select name="status" class="mt-1 min-h-10 w-full rounded-lg border-[#D7E0EA] text-sm">
                                    @foreach ($statusLabels as $value => $label)
                                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="text-xs font-semibold text-[#43546A]">Deskripsi
                                <textarea name="catatan" rows="2" maxlength="5000" class="mt-1 w-full rounded-lg border-[#D7E0EA] text-sm">{{ $item->catatan }}</textarea>
                            </label>
                            <div class="flex justify-end md:col-span-2"><button type="submit" class="arc-button arc-button--secondary min-h-10">Simpan Perubahan</button></div>
                        </form>
                    </details>
                @endif
            </article>
        @empty
            <p class="px-5 py-12 text-center text-sm text-[#68758A]">Belum ada checklist pekerjaan untuk proyek ini.</p>
        @endforelse
    </div>
</section>
