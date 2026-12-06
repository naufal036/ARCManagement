<x-app-layout>
    @php
        $statusLabels = [
            'pending' => 'Menunggu',
            'in_progress' => 'Sedang Berjalan',
            'overdue' => 'Terlambat',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];

        $statusStyles = [
            'pending' => 'bg-slate-100 text-slate-700',
            'in_progress' => 'bg-blue-100 text-blue-700',
            'overdue' => 'bg-red-100 text-red-700',
            'completed' => 'bg-emerald-100 text-emerald-700',
            'cancelled' => 'bg-gray-100 text-gray-600',
        ];

        $priorityLabels = [
            'low' => 'Rendah',
            'medium' => 'Sedang',
            'high' => 'Tinggi',
        ];

        $priorityStyles = [
            'low' => 'bg-slate-100 text-slate-700',
            'medium' => 'bg-amber-100 text-amber-700',
            'high' => 'bg-rose-100 text-rose-700',
        ];
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-[#2563EB]">Manajemen tugas</p>
                <h2 class="text-2xl font-bold text-[#0A2342]">Daftar Tugas Proyek</h2>
            </div>
            <a href="{{ route('project-task.create') }}" class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                Tambah Tugas
            </a>
        </div>
    </x-slot>

    <div class="space-y-6 px-4 py-6 sm:px-6">
        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        <div class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm">
            <form method="GET" action="{{ route('project-task.index') }}" class="flex flex-wrap items-center gap-3">
                <select name="project_assignment_id" class="min-w-[200px] flex-1 rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB] sm:flex-initial">
                    <option value="">Semua penugasan</option>
                    @foreach ($assignments as $assignment)
                        <option value="{{ $assignment->id }}" @selected((string) ($filters['project_assignment_id'] ?? '') === (string) $assignment->id)>
                            {{ $assignment->proyek?->nama_proyek }} — {{ $assignment->user?->name }}
                        </option>
                    @endforeach
                </select>

                <select name="status" class="rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                    <option value="">Semua status</option>
                    @foreach (['pending', 'in_progress', 'overdue', 'completed', 'cancelled'] as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>
                            {{ $statusLabels[$status] ?? str_replace('_', ' ', ucfirst($status)) }}
                        </option>
                    @endforeach
                </select>

                @if ($priorityAvailable)
                    <select name="priority" class="rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                        <option value="">Semua prioritas</option>
                        @foreach (['low', 'medium', 'high'] as $priority)
                            <option value="{{ $priority }}" @selected(($filters['priority'] ?? '') === $priority)>
                                {{ $priorityLabels[$priority] ?? ucfirst($priority) }}
                            </option>
                        @endforeach
                    </select>
                @endif

                <div class="flex items-center gap-2">
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                        Filter
                    </button>
                    <a href="{{ route('project-task.index') }}" class="rounded-xl border border-[#D7E0EA] bg-white px-4 py-2 text-sm font-semibold text-[#43546A] transition hover:bg-[#F8FAFC]">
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
                            <th class="px-5 py-3.5 text-left">Tugas</th>
                            <th class="px-5 py-3.5 text-left">Proyek</th>
                            <th class="px-5 py-3.5 text-left">Penanggung Jawab</th>
                            <th class="px-5 py-3.5 text-left">Tenggat</th>
                            <th class="px-5 py-3.5 text-left">Prioritas</th>
                            <th class="px-5 py-3.5 text-left">Status</th>
                            <th class="px-5 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E3E8EF] bg-white">
                        @forelse ($tasks as $task)
                            <tr class="transition hover:bg-[#F8FAFC]">
                                <td class="px-5 py-4 font-semibold text-[#0A2342]">{{ $task->task_name }}</td>
                                <td class="px-5 py-4 text-[#43546A]">{{ $task->projectAssignment?->proyek?->nama_proyek ?? '-' }}</td>
                                <td class="px-5 py-4 text-[#43546A]">{{ $task->projectAssignment?->user?->name ?? '-' }}</td>
                                <td class="px-5 py-4 text-[#43546A]">{{ $task->due_date?->format('d M Y') ?? '-' }}</td>
                                <td class="px-5 py-4">
                                    @if ($priorityAvailable && $task->priority)
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $priorityStyles[$task->priority] ?? 'bg-slate-100 text-slate-700' }}">
                                            {{ $priorityLabels[$task->priority] ?? ucfirst($task->priority) }}
                                        </span>
                                    @else
                                        <span class="text-xs text-[#64748B]">{{ $priorityAvailable ? '-' : 'Belum tersedia' }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusStyles[$task->display_status] ?? 'bg-slate-100 text-slate-700' }}">
                                        {{ $statusLabels[$task->display_status] ?? str_replace('_', ' ', ucfirst($task->display_status)) }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <div class="inline-flex flex-wrap items-center justify-center gap-3 text-xs font-semibold">
                                        <a href="{{ route('project-task.show', $task) }}" class="text-[#2563EB] hover:underline">Detail</a>
                                        <a href="{{ route('project-task.edit', $task) }}" class="text-indigo-600 hover:underline">Ubah</a>
                                        <form action="{{ route('project-task.destroy', $task) }}" method="POST" class="inline"
                                            onsubmit="return confirm('Yakin ingin menghapus tugas ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                                        </form>
                                        @if ($task->display_status !== 'completed' && $task->display_status !== 'cancelled' && $task->projectAssignment?->user_id === auth()->id())
                                            <form action="{{ route('project-task.complete', $task) }}" method="POST" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-emerald-600 hover:underline">Selesaikan</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-sm text-[#64748B]">
                                    Belum ada tugas proyek.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($tasks->hasPages())
                <div class="border-t border-[#E3E8EF] px-5 py-4">
                    {{ $tasks->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
