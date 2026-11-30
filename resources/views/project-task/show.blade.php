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
                <h2 class="text-2xl font-bold text-[#0A2342]">Detail Tugas Proyek</h2>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('project-task.index', ['project_assignment_id' => $projectTask->project_assignment_id]) }}" class="rounded-xl border border-[#D7E0EA] bg-white px-4 py-2 text-sm font-semibold text-[#43546A] transition hover:bg-[#F8FAFC]">
                    Kembali
                </a>
                <a href="{{ route('project-task.edit', $projectTask) }}" class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                    Ubah Tugas
                </a>
            </div>
        </div>
    </x-slot>

    <div class="mx-auto max-w-4xl space-y-6 px-4 py-6 sm:px-6">
        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        <div class="rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-sm">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-[#F1F5F9] pb-4">
                <h3 class="text-lg font-bold text-[#0A2342]">{{ $projectTask->task_name }}</h3>
                <a href="{{ route('project-assignment.show', $projectTask->project_assignment_id) }}" class="text-xs font-semibold text-[#2563EB] hover:underline">
                    Detail penugasan
                </a>
            </div>

            <dl class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Penugasan</dt>
                    <dd class="mt-1 text-sm font-medium text-[#0A2342]">{{ $projectTask->projectAssignment?->proyek?->nama_proyek }} — {{ $projectTask->projectAssignment?->user?->name }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Deskripsi</dt>
                    <dd class="mt-1 text-sm text-[#43546A]">{{ $projectTask->task_description ?: '-' }}</dd>
                </div>
                @if ($scheduleFieldsAvailable)
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Tanggal Mulai</dt>
                        <dd class="mt-1 text-sm text-[#43546A]">{{ $projectTask->start_date?->format('d M Y') ?? '-' }}</dd>
                    </div>
                @endif
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Tenggat</dt>
                    <dd class="mt-1 text-sm text-[#43546A]">{{ $projectTask->due_date?->format('d M Y') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Prioritas</dt>
                    <dd class="mt-1">
                        @if ($priorityAvailable && $projectTask->priority)
                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $priorityStyles[$projectTask->priority] ?? 'bg-slate-100 text-slate-700' }}">
                                {{ $priorityLabels[$projectTask->priority] ?? ucfirst($projectTask->priority) }}
                            </span>
                        @else
                            <span class="text-sm text-[#64748B]">{{ $priorityAvailable ? '-' : 'Belum tersedia' }}</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Status Otomatis</dt>
                    <dd class="mt-1">
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusStyles[$projectTask->display_status] ?? 'bg-slate-100 text-slate-700' }}">
                            {{ $statusLabels[$projectTask->display_status] ?? str_replace('_', ' ', ucfirst($projectTask->display_status)) }}
                        </span>
                    </dd>
                </div>
            </dl>

            <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-[#F1F5F9] pt-5">
                @if ($projectTask->display_status !== 'completed' && $projectTask->display_status !== 'cancelled' && $projectTask->projectAssignment?->user_id === auth()->id())
                    <form action="{{ route('project-task.complete', $projectTask) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                            Tandai Selesai
                        </button>
                    </form>
                @endif
                @if (in_array(auth()->user()?->role?->name, ['Admin', 'Direktur', 'Staff Administrasi', 'Staf Teknis'], true) && $projectTask->display_status !== 'completed' && $projectTask->display_status !== 'cancelled')
                    <form action="{{ route('project-task.cancel', $projectTask) }}" method="POST" class="flex flex-wrap items-center gap-2">
                        @csrf
                        @method('PATCH')
                        <input name="reason" maxlength="2000" placeholder="Alasan pembatalan" class="w-56 rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                        <button type="submit" class="rounded-xl border border-red-200 bg-red-50 px-4 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-100">
                            Batalkan
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
