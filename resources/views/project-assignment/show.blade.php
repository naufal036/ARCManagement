<x-app-layout>
    @php
        $assignmentStatusLabels = [
            'active' => 'Aktif',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];

        $assignmentStatusStyles = [
            'active' => 'bg-emerald-100 text-emerald-700',
            'completed' => 'bg-blue-100 text-blue-700',
            'cancelled' => 'bg-slate-100 text-slate-600',
        ];

        $taskStatusLabels = [
            'pending' => 'Menunggu',
            'in_progress' => 'Sedang Berjalan',
            'overdue' => 'Terlambat',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];

        $taskStatusStyles = [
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
                <p class="text-sm font-medium text-[#2563EB]">Tim & penugasan</p>
                <h2 class="text-2xl font-bold text-[#0A2342]">Detail Penugasan Proyek</h2>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('project-assignment.index') }}" class="rounded-xl border border-[#D7E0EA] bg-white px-4 py-2 text-sm font-semibold text-[#43546A] transition hover:bg-[#F8FAFC]">
                    Kembali
                </a>
                <a href="{{ route('project-assignment.edit', $projectAssignment) }}" class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                    Ubah Penugasan
                </a>
            </div>
        </div>
    </x-slot>

    <div class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6">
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
            <div class="mb-5 border-b border-[#F1F5F9] pb-4">
                <h3 class="text-base font-bold text-[#0A2342]">Informasi Penugasan</h3>
                <p class="text-xs text-[#64748B]">Rincian anggota dan peran pada proyek terkait.</p>
            </div>
            <dl class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Proyek</dt>
                    <dd class="mt-1 text-sm font-bold text-[#0A2342]">{{ $projectAssignment->proyek?->nama_proyek ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Anggota</dt>
                    <dd class="mt-1 text-sm font-medium text-[#0A2342]">{{ $projectAssignment->memberName() }} <span class="text-xs font-normal text-slate-500">({{ $projectAssignment->memberType() }})</span></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Posisi</dt>
                    <dd class="mt-1 text-sm text-[#43546A]">{{ $projectAssignment->role_in_project }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Tanggal Penugasan</dt>
                    <dd class="mt-1 text-sm text-[#43546A]">{{ $projectAssignment->assigned_date?->format('d M Y') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Status</dt>
                    <dd class="mt-1">
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $assignmentStatusStyles[$projectAssignment->status] ?? 'bg-slate-100 text-slate-700' }}">
                            {{ $assignmentStatusLabels[$projectAssignment->status] ?? ucfirst($projectAssignment->status) }}
                        </span>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">NPWP</dt>
                    <dd class="mt-1 text-sm text-[#43546A]">
                        @if ($projectAssignment->npwp_path)
                            <a href="{{ route('project-assignment.documents.view', [$projectAssignment, 'npwp']) }}" class="text-[#2563EB] hover:underline">{{ $projectAssignment->npwp_file_name }}</a>
                            <a href="{{ route('project-assignment.documents.download', [$projectAssignment, 'npwp']) }}" class="ml-2 text-xs text-[#64748B] hover:underline">Unduh</a>
                        @else
                            —
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">SKK</dt>
                    <dd class="mt-1 text-sm text-[#43546A]">
                        @if ($projectAssignment->skk_path)
                            <a href="{{ route('project-assignment.documents.view', [$projectAssignment, 'skk']) }}" class="text-[#2563EB] hover:underline">{{ $projectAssignment->skk_file_name }}</a>
                            <a href="{{ route('project-assignment.documents.download', [$projectAssignment, 'skk']) }}" class="ml-2 text-xs text-[#64748B] hover:underline">Unduh</a>
                        @else
                            —
                        @endif
                    </dd>
                </div>
            </dl>
        </section>

        <section class="overflow-hidden rounded-2xl border border-[#E3E8EF] bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E3E8EF] p-6">
                <div>
                    <h3 class="text-base font-bold text-[#0A2342]">Tugas Proyek</h3>
                    <p class="text-xs text-[#64748B]">Daftar tugas yang diberikan pada penugasan ini.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('project-task.index', ['project_assignment_id' => $projectAssignment->id]) }}" class="rounded-xl border border-[#D7E0EA] bg-white px-4 py-2 text-xs font-semibold text-[#43546A] transition hover:bg-[#F8FAFC]">
                        Lihat Daftar Tugas
                    </a>
                    <a href="{{ route('project-task.create', ['project_assignment_id' => $projectAssignment->id]) }}" class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                        + Tambah Tugas
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E3E8EF] text-sm">
                    <thead class="bg-[#F8FAFC] text-xs font-semibold uppercase tracking-wider text-[#64748B]">
                        <tr>
                            <th class="px-5 py-3.5 text-left">Nama Tugas</th>
                            <th class="px-5 py-3.5 text-left">Mulai</th>
                            <th class="px-5 py-3.5 text-left">Tenggat</th>
                            <th class="px-5 py-3.5 text-left">Prioritas</th>
                            <th class="px-5 py-3.5 text-left">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E3E8EF] bg-white">
                        @forelse ($projectAssignment->projectTasks as $task)
                            <tr class="transition hover:bg-[#F8FAFC]">
                                <td class="px-5 py-4 font-semibold">
                                    <a href="{{ route('project-task.show', $task) }}" class="text-[#2563EB] hover:underline">{{ $task->task_name }}</a>
                                </td>
                                <td class="px-5 py-4 text-[#43546A]">{{ $task->start_date?->format('d M Y') ?? '-' }}</td>
                                <td class="px-5 py-4 text-[#43546A]">{{ $task->due_date?->format('d M Y') ?? '-' }}</td>
                                <td class="px-5 py-4">
                                    @if ($task->priority)
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $priorityStyles[$task->priority] ?? 'bg-slate-100 text-slate-700' }}">
                                            {{ $priorityLabels[$task->priority] ?? ucfirst($task->priority) }}
                                        </span>
                                    @else
                                        <span class="text-xs text-[#64748B]">-</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $taskStatusStyles[$task->status] ?? 'bg-slate-100 text-slate-700' }}">
                                        {{ $taskStatusLabels[$task->status] ?? str_replace('_', ' ', ucfirst($task->status)) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-sm text-[#64748B]">
                                    Belum ada tugas pada penugasan ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
