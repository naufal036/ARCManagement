<x-app-layout>
    @php
        $statusLabels = [
            'active' => 'Aktif',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];

        $statusStyles = [
            'active' => 'bg-emerald-100 text-emerald-700',
            'completed' => 'bg-blue-100 text-blue-700',
            'cancelled' => 'bg-slate-100 text-slate-600',
        ];
    @endphp

    <x-slot name="header">
        @if (! $selectedProject)
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-[#2563EB]">Tim & penugasan</p>
                <h2 class="text-2xl font-bold text-[#0A2342]">Penugasan Proyek</h2>
            </div>
            <a href="{{ route('project-assignment.create') }}" class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                Tambah Penugasan
            </a>
        </div>
        @endif
    </x-slot>

    <div class="space-y-6 px-4 py-6 sm:px-6">
        @if ($selectedProject)
            <x-project-identity-header :proyek="$selectedProject" active-tab="team" />
            @can('create', \App\Models\ProjectAssignment::class)
                <div class="flex justify-end"><a href="{{ route('project-assignment.create', ['project_id' => $selectedProject->id]) }}" class="arc-button arc-button--primary">Tambah Penugasan</a></div>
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

        <div class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm">
            <form method="GET" action="{{ route('project-assignment.index') }}" class="flex flex-wrap items-center gap-3">
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari proyek, kode, anggota, atau role" class="min-w-[240px] flex-1 rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                @if ($selectedProject)
                    <input type="hidden" name="project_id" value="{{ $selectedProject->id }}">
                    <p class="rounded-xl border border-[#E2E7EF] bg-[#F8FAFC] px-3 py-2 text-sm font-semibold text-[#142D50]">{{ $selectedProject->nama_proyek }}</p>
                @else
                    <select name="project_id" class="min-w-[200px] flex-1 rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB] sm:flex-initial">
                        <option value="">Semua proyek</option>
                        @foreach ($proyeks as $proyek)
                            <option value="{{ $proyek->id }}" @selected((string) ($filters['project_id'] ?? '') === (string) $proyek->id)>
                                {{ $proyek->nama_proyek }}
                            </option>
                        @endforeach
                    </select>
                @endif

                <select name="status" class="rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                    <option value="">Semua status</option>
                    @foreach ($statusLabels as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>

                <div class="flex items-center gap-2">
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                        Filter
                    </button>
                    <a href="{{ route('project-assignment.index', $selectedProject ? ['project_id' => $selectedProject->id] : []) }}" class="rounded-xl border border-[#D7E0EA] bg-white px-4 py-2 text-sm font-semibold text-[#43546A] transition hover:bg-[#F8FAFC]">
                        Atur Ulang
                    </a>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl border border-[#E3E8EF] bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E3E8EF] text-sm">
                    <thead class="bg-[#F8FAFC] text-xs font-semibold uppercase tracking-wider text-[#64748B]">
                        <tr>
                            <th class="px-5 py-3.5 text-left">Proyek</th>
                            <th class="px-5 py-3.5 text-left">Anggota</th>
                            <th class="px-5 py-3.5 text-left">Posisi</th>
                            <th class="px-5 py-3.5 text-left">Tanggal</th>
                            <th class="px-5 py-3.5 text-left">Status</th>
                            <th class="px-5 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E3E8EF] bg-white">
                        @forelse ($assignments as $assignment)
                            <tr class="transition hover:bg-[#F8FAFC]">
                                <td class="px-5 py-4 font-semibold text-[#0A2342]">{{ $assignment->proyek?->nama_proyek ?? '-' }}</td>
                                <td class="px-5 py-4 text-[#43546A]"><span class="font-semibold">{{ $assignment->memberName() }}</span><span class="mt-1 block text-xs text-slate-500">{{ $assignment->memberType() }}</span></td>
                                <td class="px-5 py-4 text-[#43546A]">{{ $assignment->role_in_project }}</td>
                                <td class="px-5 py-4 text-[#43546A]">{{ $assignment->assigned_date?->format('d M Y') ?? '-' }}</td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusStyles[$assignment->status] ?? 'bg-slate-100 text-slate-700' }}">
                                        {{ $statusLabels[$assignment->status] ?? ucfirst($assignment->status) }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <div class="inline-flex flex-wrap items-center justify-center gap-3 text-xs font-semibold">
                                        <a href="{{ route('project-assignment.show', $assignment) }}" class="text-[#2563EB] hover:underline">Detail</a>
                                        @can('update', $assignment)
                                            <a href="{{ route('project-assignment.edit', $assignment) }}" class="text-indigo-600 hover:underline">Ubah</a>
                                        @endcan
                                        @can('delete', $assignment)
                                            <form action="{{ route('project-assignment.destroy', $assignment) }}" method="POST" class="inline"
                                                onsubmit="return confirm('Yakin ingin menghapus penugasan ini beserta tugasnya?')">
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
                                <td colspan="6" class="px-5 py-10 text-center text-sm text-[#64748B]">
                                    Belum ada data penugasan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($assignments->hasPages())
                <div class="border-t border-[#E3E8EF] px-5 py-4">
                    {{ $assignments->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
