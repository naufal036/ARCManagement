<x-app-layout>
    @php
        $statusLabels = [
            'All Things' => 'Semua',
            'In Progress' => 'Sedang Berjalan',
            'On Review' => 'Dalam Tinjauan',
            'Need Changes' => 'Perlu Revisi',
            'Completed' => 'Selesai',
        ];

        $statusStyles = [
            'In Progress' => 'bg-emerald-100 text-emerald-700',
            'On Review' => 'bg-amber-100 text-amber-700',
            'Need Changes' => 'bg-orange-100 text-orange-700',
            'Completed' => 'bg-blue-100 text-blue-700',
        ];

        $priorityLabels = [
            'Prioritas I' => 'Prioritas I',
            'Prioritas II' => 'Prioritas II',
            'Prioritas III' => 'Prioritas III',
            'High Urgent' => 'Sangat Mendesak',
            'Low Urgent' => 'Prioritas Rendah',
        ];

        $priorityStyles = [
            'Prioritas I' => 'bg-rose-100 text-rose-700',
            'Prioritas II' => 'bg-amber-100 text-amber-700',
            'Prioritas III' => 'bg-slate-100 text-slate-700',
            'High Urgent' => 'bg-red-100 text-red-700',
            'Low Urgent' => 'bg-sky-100 text-sky-700',
        ];
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-[#2563EB]">Ruang kerja pribadi</p>
                <h2 class="text-2xl font-bold text-[#0A2342]">Aktivitas</h2>
            </div>
            @if ($reportingAvailable)
                <button type="button" onclick="openActivityModal()" class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                    Tambah Aktivitas
                </button>
            @endif
        </div>
    </x-slot>

    <div class="space-y-6 px-4 sm:px-6">
        @if (! $reportingAvailable)
            <div role="status" class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800">
                Laporan pengguna belum tersedia karena tabel database belum siap. Hubungi administrator untuk menyiapkan modul laporan.
            </div>
        @endif

        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form id="report-form" method="POST" action="{{ route('reports.store') }}" class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-950/50 p-4 sm:p-8" aria-hidden="true">
            @csrf
            <div class="mx-auto max-h-[calc(100vh-2rem)] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl sm:max-h-[calc(100vh-4rem)]">
            <div class="mb-4 flex items-center justify-between border-b border-[#F1F5F9] pb-3">
                <div>
                    <h3 class="text-base font-bold text-[#0A2342]">Tambah Aktivitas</h3>
                    <p class="text-xs text-[#64748B]">Catat aktivitas, target, dan konteks pekerjaan Anda.</p>
                </div>
                <button type="button" onclick="closeActivityModal()" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-lg text-[#64748B] hover:bg-[#F8FAFC] hover:text-[#0A2342]" aria-label="Tutup modal">×</button>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="new-report-title" class="mb-1.5 block text-xs font-semibold text-[#43546A]">Nama Aktivitas</label>
                    <input id="new-report-title" name="title" required placeholder="Contoh: Pemeriksaan progres mingguan" class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                </div>

                <div>
                    <label for="new-report-project" class="mb-1.5 block text-xs font-semibold text-[#43546A]">Proyek Terkait</label>
                    <select id="new-report-project" name="proyek_id" class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                        <option value="">Tanpa proyek</option>
                        @foreach ($projects as $project)
                            <option value="{{ $project->id }}">{{ $project->nama_proyek }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="new-report-status" class="mb-1.5 block text-xs font-semibold text-[#43546A]">Status</label>
                    <select id="new-report-status" name="status" class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                        @foreach (array_slice($statuses, 1) as $status)
                            <option value="{{ $status }}">{{ $statusLabels[$status] ?? $status }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="new-report-priority" class="mb-1.5 block text-xs font-semibold text-[#43546A]">Prioritas</label>
                    <select id="new-report-priority" name="priority" class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                        @foreach (['Prioritas I', 'Prioritas II', 'Prioritas III', 'High Urgent', 'Low Urgent'] as $priority)
                            <option value="{{ $priority }}">{{ $priorityLabels[$priority] ?? $priority }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="new-report-due-date" class="mb-1.5 block text-xs font-semibold text-[#43546A]">Tanggal Aktivitas</label>
                    <input id="new-report-due-date" type="date" name="due_date" class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                </div>

                <div class="md:col-span-2">
                    <label for="new-report-notes" class="mb-1.5 block text-xs font-semibold text-[#43546A]">Catatan (Opsional)</label>
                    <textarea id="new-report-notes" name="notes" rows="3" placeholder="Tambahkan detail atau keterangan tambahan..." class="w-full rounded-xl border-[#D7E0EA] text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]"></textarea>
                </div>
            </div>

            <div class="mt-5 flex items-center justify-end gap-2 border-t border-[#F1F5F9] pt-4">
                <button type="button" onclick="closeActivityModal()" class="rounded-xl border border-[#D7E0EA] bg-white px-4 py-2.5 text-sm font-semibold text-[#43546A] transition hover:bg-[#F8FAFC]">
                    Batal
                </button>
                <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                    Simpan Aktivitas
                </button>
            </div>
            </div>
        </form>

        <div class="flex gap-2 overflow-x-auto py-1">
            @foreach ($statuses as $status)
                <a href="{{ route('reports.index', ['status' => $status, 'month' => $month->format('Y-m')]) }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition {{ $selectedStatus === $status ? 'bg-[#0A2342] text-white shadow-sm' : 'border border-[#E3E8EF] bg-white text-[#5B6B80] hover:bg-[#F8FAFC] hover:text-[#0A2342]' }}">
                    {{ $statusLabels[$status] ?? $status }}
                </a>
            @endforeach
        </div>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($reports as $report)
                <article class="flex flex-col justify-between rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm transition hover:border-[#CBD5E1]">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="font-bold text-[#0A2342]">{{ $report->title }}</h3>
                            <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusStyles[$report->status] ?? 'bg-slate-100 text-slate-700' }}">
                                {{ $statusLabels[$report->status] ?? $report->status }}
                            </span>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded-md bg-[#F8FAFC] px-2.5 py-1 font-medium text-[#43546A] ring-1 ring-[#E3E8EF]">
                                {{ $report->proyek?->nama_proyek ?? 'Tanpa proyek' }}
                            </span>
                            <span class="rounded-full px-2.5 py-1 font-semibold {{ $priorityStyles[$report->priority] ?? 'bg-slate-100 text-slate-700' }}">
                                {{ $priorityLabels[$report->priority] ?? $report->priority }}
                            </span>
                        </div>

                        <p class="mt-3 text-xs text-[#64748B]">
                            Tenggat: <span class="font-medium text-[#43546A]">{{ $report->due_date?->format('d M Y') ?? 'Tanpa tenggat' }}</span>
                        </p>

                        @if ($report->notes)
                            <p class="mt-3 text-sm leading-relaxed text-[#5B6B80]">{{ $report->notes }}</p>
                        @endif
                    </div>

                    <div class="mt-5 border-t border-[#F1F5F9] pt-3">
                        <details class="group">
                            <summary class="flex cursor-pointer list-none items-center justify-between text-xs font-semibold text-[#2563EB] hover:underline">
                                <span>Ubah Laporan</span>
                                <span class="text-[#64748B] transition group-open:rotate-180">▾</span>
                            </summary>
                            <form method="POST" action="{{ route('reports.update', $report) }}" class="mt-3 space-y-3 rounded-xl border border-[#E3E8EF] bg-[#F8FAFC] p-3.5">
                                @csrf
                                @method('PUT')
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-[#43546A]">Judul</label>
                                    <input name="title" value="{{ $report->title }}" required class="w-full rounded-xl border-[#D7E0EA] bg-white text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-[#43546A]">Proyek</label>
                                    <select name="proyek_id" class="w-full rounded-xl border-[#D7E0EA] bg-white text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                                        <option value="">Tanpa proyek</option>
                                        @foreach ($projects as $project)
                                            <option value="{{ $project->id }}" @selected($report->proyek_id === $project->id)>{{ $project->nama_proyek }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-[#43546A]">Status</label>
                                        <select name="status" class="w-full rounded-xl border-[#D7E0EA] bg-white text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                                            @foreach (array_slice($statuses, 1) as $status)
                                                <option value="{{ $status }}" @selected($report->status === $status)>{{ $statusLabels[$status] ?? $status }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-[#43546A]">Prioritas</label>
                                        <select name="priority" class="w-full rounded-xl border-[#D7E0EA] bg-white text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                                            @foreach (['Prioritas I', 'Prioritas II', 'Prioritas III', 'High Urgent', 'Low Urgent'] as $priority)
                                                <option value="{{ $priority }}" @selected($report->priority === $priority)>{{ $priorityLabels[$priority] ?? $priority }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-[#43546A]">Tenggat</label>
                                    <input type="date" name="due_date" value="{{ $report->due_date?->format('Y-m-d') }}" class="w-full rounded-xl border-[#D7E0EA] bg-white text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-[#43546A]">Catatan</label>
                                    <textarea name="notes" rows="2" class="w-full rounded-xl border-[#D7E0EA] bg-white text-sm text-[#0A2342] focus:border-[#2563EB] focus:ring-[#2563EB]">{{ $report->notes }}</textarea>
                                </div>
                                <div class="flex justify-end pt-1">
                                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                                        Simpan Perubahan
                                    </button>
                                </div>
                            </form>
                        </details>

                        <form method="POST" action="{{ route('reports.destroy', $report) }}" onsubmit="return confirm('Yakin ingin menghapus laporan ini?')" class="mt-3">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">Hapus</button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-[#CBD5E1] bg-white p-10 text-center text-sm text-[#64748B] md:col-span-2 xl:col-span-3">
                    Belum ada laporan pada filter ini.
                </div>
            @endforelse
        </div>

        <section class="rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-[#0A2342]">Pengingat Kalender</h3>
                    <p class="text-sm text-[#64748B]">Tenggat laporan Anda untuk {{ $month->locale('id')->translatedFormat('F Y') }}.</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('reports.index', ['status' => $selectedStatus, 'month' => $month->subMonth()->format('Y-m')]) }}" class="rounded-xl border border-[#D7E0EA] bg-white px-3.5 py-2 text-sm font-semibold text-[#0A2342] transition hover:bg-[#F8FAFC]" aria-label="Bulan sebelumnya">‹</a>
                    <a href="{{ route('reports.index', ['status' => $selectedStatus, 'month' => $month->addMonth()->format('Y-m')]) }}" class="rounded-xl border border-[#D7E0EA] bg-white px-3.5 py-2 text-sm font-semibold text-[#0A2342] transition hover:bg-[#F8FAFC]" aria-label="Bulan berikutnya">›</a>
                </div>
            </div>

            <div class="mb-4 flex items-center gap-2" role="tablist" aria-label="Tampilan kalender">
                <button type="button" data-calendar-view="month" class="rounded-lg bg-[#0A2342] px-3 py-2 text-xs font-semibold text-white">Bulan</button>
                <button type="button" data-calendar-view="list" class="rounded-lg border border-[#D7E0EA] px-3 py-2 text-xs font-semibold text-[#43546A]">Daftar</button>
                <span class="ml-auto text-xs text-[#68758A]">Klik tanggal untuk menambah aktivitas</span>
            </div>
            <div id="calendar-month-view" class="mt-5 overflow-x-auto">
                <div class="grid min-w-[620px] grid-cols-7 gap-2 text-center text-xs">
                    @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $weekday)
                        <div class="pb-1 font-semibold uppercase tracking-wider text-[#64748B]">{{ $weekday }}</div>
                    @endforeach

                    @for ($blank = 0; $blank < $leadingDays; $blank++)
                        <div class="min-h-24 rounded-xl bg-[#F8FAFC]"></div>
                    @endfor

                    @foreach ($calendarDays as $calendarDay)
                        <button type="button" onclick="openActivityModal('{{ $calendarDay->format('Y-m-d') }}')" class="min-h-24 w-full rounded-xl border p-2.5 text-left transition {{ $calendarDay->isToday() ? 'border-[#2563EB] bg-blue-50/30' : 'border-[#E3E8EF] bg-white hover:border-[#CBD5E1]' }}">
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-semibold {{ $calendarDay->isToday() ? 'bg-[#2563EB] text-white' : 'text-[#0A2342]' }}">
                                {{ $calendarDay->day }}
                            </span>
                            @foreach ($reports->filter(fn ($calendarReport): bool => $calendarReport->due_date?->isSameDay($calendarDay)) as $calendarReport)
                                <p class="mt-1.5 truncate rounded-md bg-blue-50 px-1.5 py-0.5 text-[11px] font-medium text-blue-700" title="{{ $calendarReport->title }}">
                                    {{ $calendarReport->title }}
                                </p>
                            @endforeach
                        </button>
                    @endforeach
                </div>
            </div>
            <div id="calendar-list-view" class="mt-5 hidden space-y-2">
                @forelse ($reports->filter(fn ($report): bool => $report->due_date?->isSameMonth($month)) as $activity)
                    <button type="button" onclick="openActivityModal('{{ $activity->due_date?->format('Y-m-d') }}')" class="flex w-full items-center justify-between rounded-xl border border-[#E3E8EF] p-4 text-left hover:bg-[#F8FAFC]"><span><strong class="block text-sm text-[#17243A]">{{ $activity->title }}</strong><span class="text-xs text-[#68758A]">{{ $activity->due_date?->format('d M Y') }} · {{ $activity->proyek?->nama_proyek ?? 'Tanpa proyek' }}</span></span><span class="text-xs font-semibold text-[#2864D9]">{{ $statusLabels[$activity->status] ?? $activity->status }}</span></button>
                @empty
                    <p class="rounded-xl border border-dashed border-[#CBD5E1] p-6 text-center text-sm text-[#68758A]">Belum ada aktivitas pada bulan ini.</p>
                @endforelse
            </div>
        </section>
    </div>
    <script>
        const activityModal = document.getElementById('report-form');
        const activityDate = document.getElementById('new-report-due-date');
        function openActivityModal(date = '') { if (date) activityDate.value = date; activityModal.classList.remove('hidden'); activityModal.setAttribute('aria-hidden', 'false'); document.body.classList.add('overflow-hidden'); document.getElementById('new-report-title')?.focus(); }
        function closeActivityModal() { activityModal.classList.add('hidden'); activityModal.setAttribute('aria-hidden', 'true'); document.body.classList.remove('overflow-hidden'); }
        document.addEventListener('keydown', event => { if (event.key === 'Escape' && !activityModal.classList.contains('hidden')) closeActivityModal(); });
        document.querySelectorAll('[data-calendar-view]').forEach(button => button.addEventListener('click', () => { const list = button.dataset.calendarView === 'list'; document.getElementById('calendar-month-view').classList.toggle('hidden', list); document.getElementById('calendar-list-view').classList.toggle('hidden', !list); document.querySelectorAll('[data-calendar-view]').forEach(item => item.classList.toggle('bg-[#0A2342]', item === button)); document.querySelectorAll('[data-calendar-view]').forEach(item => item.classList.toggle('text-white', item === button)); }));
        @if ($errors->any()) openActivityModal(@js(old('due_date'))); @endif
    </script>
</x-app-layout>
