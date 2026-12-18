<x-app-layout>
    <div class="space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        <x-project-identity-header :proyek="$proyek" active-tab="rab" />

        <section class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-[#2864D9]">Perencanaan Anggaran</p>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#142D50]">{{ __('Rencana Anggaran Biaya') }}</h1>
                    <p class="mt-1 text-sm text-slate-600">Susun uraian, kelompok pekerjaan, dan nominal biaya untuk proyek.</p>
                </div>
                <div class="w-full lg:max-w-sm">
                    <label for="rab-project-selector" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Proyek</label>
                    <select id="rab-project-selector" class="w-full rounded-xl border-slate-300 text-sm focus:border-[#2864D9] focus:ring-[#2864D9]">
                        @foreach ($projects as $project)
                            <option value="{{ route('project-rab.show', $project) }}" @selected($project->is($proyek))>{{ $project->kode_proyek }} · {{ $project->nama_proyek }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        @if (session('success'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        @unless ($schemaAvailable)
            <div role="status" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-4 text-sm text-amber-900">
                Tabel RAB belum tersedia pada database ini. Terapkan migration baru untuk mengaktifkan penyimpanan RAB; data database tidak diubah otomatis.
            </div>
        @endunless

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Nilai Kontrak</p><p class="mt-2 text-xl font-bold text-[#142D50]">Rp {{ number_format((float) ($proyek->nilai_kontrak ?? 0), 2, ',', '.') }}</p></article>
            <article class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Nilai Kontrak</p><p class="mt-2 text-xl font-bold text-[#142D50]">Rp {{ number_format((float) ($proyek->nilai_kontrak ?? 0), 2, ',', '.') }}</p></article>
            <article class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Sub Total RAB</p><p id="rab-grand-total" class="mt-2 text-xl font-bold text-[#142D50]">Rp {{ number_format((float) ($rab?->items->sum('nominal_biaya') ?? 0), 2, ',', '.') }}</p></article>
            <article class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">Status Pengajuan</p>
                <p class="mt-2 font-bold text-[#142D50]">{{ $rab?->status_pengajuan === 'submitted' ? 'Diajukan' : 'Draf' }}</p>
                <p class="mt-1 text-xs text-slate-500">Validasi: {{ match ($rab?->status_validasi) {'approved' => 'Disetujui · edit operasional diizinkan', 'revision_required' => 'Perlu Revisi', 'rejected' => 'Ditolak', default => 'Menunggu / Belum Diajukan'} }}</p>
            </article>
        </section>

        @if ($rab?->catatan_validasi)
            <section class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900"><span class="font-semibold">Catatan validasi:</span> {{ $rab->catatan_validasi }} <span class="text-amber-800">· {{ $rab->validator?->name ?? 'Validator' }}</span></section>
        @endif

        @if ($canManage && $schemaAvailable)
            <form id="rab-form" method="POST" action="{{ route('project-rab.update', $proyek) }}" class="space-y-5">
                @csrf
                @method('PUT')
                <input type="hidden" name="items_present" value="1">
                <section class="overflow-hidden rounded-2xl border border-[#E3E8EF] bg-white shadow-sm">
                    <div class="flex flex-col gap-3 border-b border-[#E3E8EF] px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div><h2 class="font-bold text-[#142D50]">{{ __('Rekapitulasi Rencana Anggaran Biaya') }}</h2><p class="mt-1 text-xs text-slate-500">{{ __('Perubahan tersimpan ke database melalui tombol Simpan.') }}</p></div>
                        <button type="button" id="add-rab-row" class="inline-flex items-center justify-center rounded-xl border border-[#2864D9] px-4 py-2 text-sm font-semibold text-[#2864D9] hover:bg-blue-50">+ Tambah Baris</button>
                    </div>
                    <div class="border-b border-[#E3E8EF] px-4 py-3 sm:px-5">
                        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Kelompok pekerjaan">
                            @foreach ($menuKeys as $index => $menuKey)
                                <button type="button" role="tab" data-rab-tab="{{ $menuKey }}" aria-selected="{{ $index === 0 ? 'true' : 'false' }}" class="rounded-lg px-3 py-2 text-sm font-semibold {{ $index === 0 ? 'bg-[#142D50] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">{{ __('MENU') }} {{ $index + 1 }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        @foreach ($menuKeys as $index => $menuKey)
                            <div data-rab-panel="{{ $menuKey }}" @class(['hidden' => $index !== 0])>
                                <table class="w-full min-w-[760px] text-left text-sm">
                                    <thead class="bg-[#F5F7FA] text-xs uppercase tracking-wide text-slate-500"><tr><th class="w-16 px-5 py-3">No.</th><th class="px-5 py-3">Uraian Pekerjaan</th><th class="w-64 px-5 py-3">Nominal Biaya (Rp)</th><th class="w-20 px-5 py-3 text-right">Aksi</th></tr></thead>
                                    <tbody data-rab-rows="{{ $menuKey }}" class="divide-y divide-slate-100">
                                        @foreach (($itemsByMenu->get($menuKey) ?? collect()) as $item)
                                            <tr data-rab-row>
                                                <td class="px-5 py-3 text-slate-500" data-row-number></td>
                                                <td class="px-5 py-3"><input type="hidden" name="items[{{ $menuKey }}_{{ $item->id }}][id]" value="{{ $item->id }}"><input type="hidden" name="items[{{ $menuKey }}_{{ $item->id }}][menu_key]" value="{{ $menuKey }}"><input type="hidden" name="items[{{ $menuKey }}_{{ $item->id }}][urutan]" value="{{ $item->urutan }}" data-row-order><input name="items[{{ $menuKey }}_{{ $item->id }}][uraian_pekerjaan]" value="{{ $item->uraian_pekerjaan }}" required maxlength="500" class="w-full rounded-lg border-slate-300 text-sm" placeholder="Uraian pekerjaan"></td>
                                                <td class="px-5 py-3"><input name="items[{{ $menuKey }}_{{ $item->id }}][nominal_biaya]" type="number" min="0" max="9999999999999999.99" step="0.01" value="{{ $item->nominal_biaya }}" required data-rab-amount class="w-full rounded-lg border-slate-300 text-right text-sm tabular-nums"><p data-rab-currency class="mt-1 text-right text-xs text-slate-500"></p></td>
                                                <td class="px-5 py-3 text-right"><button type="button" data-remove-rab-row class="rounded-lg px-2 py-1 text-xs font-semibold text-red-600 hover:bg-red-50" aria-label="Hapus uraian">Hapus</button></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot class="border-t border-slate-200 bg-slate-50"><tr><th colspan="2" class="px-5 py-3 text-right text-slate-600">Subtotal MENU {{ $index + 1 }}</th><th data-menu-subtotal="{{ $menuKey }}" class="px-5 py-3 text-right font-bold text-[#142D50]">Rp 0,00</th><th></th></tr></tfoot>
                                </table>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#E3E8EF] bg-slate-50 px-5 py-4">
                        <p class="text-sm text-slate-600">Total RAB <strong id="rab-total-inline" class="ml-2 text-lg text-[#142D50]"></strong></p>
                        <button type="submit" class="rounded-xl bg-[#142D50] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1D416D]">Simpan RAB</button>
                    </div>
                </section>
            </form>
        @else
            <section class="overflow-hidden rounded-2xl border border-[#E3E8EF] bg-white shadow-sm">
                <div class="border-b border-[#E3E8EF] px-5 py-4"><h2 class="font-bold text-[#142D50]">{{ __('Rekapitulasi Rencana Anggaran Biaya') }}</h2></div>
                <div class="overflow-x-auto"><table class="w-full min-w-[700px] text-left text-sm"><thead class="bg-[#F5F7FA] text-xs uppercase text-slate-500"><tr><th class="px-5 py-3">Kelompok</th><th class="px-5 py-3">Uraian Pekerjaan</th><th class="px-5 py-3 text-right">Nominal Biaya</th></tr></thead><tbody class="divide-y divide-slate-100">
                    @forelse ($rab?->items ?? collect() as $item)
                        <tr><td class="px-5 py-3">{{ strtoupper(str_replace('_', ' ', $item->menu_key)) }}</td><td class="px-5 py-3">{{ $item->uraian_pekerjaan }}</td><td class="px-5 py-3 text-right">Rp {{ number_format((float) $item->nominal_biaya, 2, ',', '.') }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="px-5 py-12 text-center text-slate-500">Belum ada rincian RAB untuk proyek ini.</td></tr>
                    @endforelse
                </tbody></table></div>
            </section>
        @endif

        @if ($rab && $canManage && $schemaAvailable && $rab->items->isNotEmpty() && in_array($rab->status_validasi, ['revision_required', 'rejected', 'pending'], true))
            <form method="POST" action="{{ route('project-rab.submit', $proyek) }}" class="flex flex-wrap items-end justify-end gap-3">@csrf<label class="text-left text-sm font-medium text-slate-600">Penerima validasi<select name="recipient_id" required class="mt-1 rounded-xl border-slate-300"><option value="">Pilih penerima</option>@foreach($validationRecipients as $recipient)<option value="{{ $recipient->id }}">{{ $recipient->name }} · {{ $recipient->role?->name }}</option>@endforeach</select></label><button class="rounded-xl bg-[#2864D9] px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Ajukan RAB untuk Validasi</button></form>
        @endif

        @if ($rab && $canValidate && $schemaAvailable && $rab->status_pengajuan === 'submitted' && $rab->status_validasi === 'pending')
            <section class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm sm:p-6">
                <h2 class="font-bold text-[#142D50]">Validasi RAB</h2>
                <form method="POST" action="{{ route('project-rab.validation', $proyek) }}" class="mt-4 grid gap-4 md:grid-cols-[1fr_2fr_auto] md:items-end">@csrf
                    <div><label for="status_validasi" class="mb-1 block text-sm font-medium text-slate-600">Keputusan</label><select id="status_validasi" name="status_validasi" class="w-full rounded-xl border-slate-300" required><option value="approved">Disetujui</option><option value="revision_required">Perlu Revisi</option><option value="rejected">Ditolak</option></select></div>
                    <div><label for="catatan_validasi" class="mb-1 block text-sm font-medium text-slate-600">Catatan</label><textarea id="catatan_validasi" name="catatan_validasi" rows="2" maxlength="5000" class="w-full rounded-xl border-slate-300" placeholder="Wajib untuk revisi atau penolakan"></textarea></div>
                    <button class="rounded-xl bg-[#142D50] px-5 py-2.5 text-sm font-semibold text-white">Simpan Validasi</button>
                </form>
            </section>
        @endif

        <section class="grid gap-4 md:grid-cols-2">
            <article class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm"><h2 class="font-bold text-[#142D50]">Status Pengajuan</h2><p class="mt-2 text-sm text-slate-600">{{ $rab?->status_pengajuan === 'submitted' ? 'Diajukan' : 'Draf' }} · {{ $rab?->submitted_by ? 'Diajukan oleh '.($rab->pengaju?->name ?? 'Pengguna').' pada '.($rab->submitted_at?->format('d M Y H:i') ?? '-') : 'Belum diajukan' }}</p></article>
            <article class="rounded-2xl border border-[#E3E8EF] bg-white p-5 shadow-sm"><h2 class="font-bold text-[#142D50]">Status Validasi</h2><p class="mt-2 text-sm text-slate-600">{{ $rab?->status_validasi === 'approved' ? 'Disetujui' : ($rab?->status_validasi === 'revision_required' ? 'Perlu Revisi' : ($rab?->status_validasi === 'rejected' ? 'Ditolak' : 'Belum divalidasi')) }} · {{ $rab?->validated_by ? 'oleh '.($rab->validator?->name ?? 'Pengguna').' pada '.($rab->validated_at?->format('d M Y H:i') ?? '-') : 'Belum ada validator' }}</p></article>
        </section>
    </div>

    @if ($canManage && $schemaAvailable)
        <script>
            (() => {
                const selector = document.getElementById('rab-project-selector');
                const form = document.getElementById('rab-form');
                const addButton = document.getElementById('add-rab-row');
                const integerFormatter = new Intl.NumberFormat('id-ID');
                selector?.addEventListener('change', () => { window.location.assign(selector.value); });

                function parseCents(value) {
                    const normalizedValue = String(value ?? '').trim();
                    const match = normalizedValue.match(/^(\d+)(?:\.(\d{0,2}))?$/);
                    if (!match) return 0n;
                    return (BigInt(match[1]) * 100n) + BigInt((match[2] ?? '').padEnd(2, '0') || '0');
                }

                function formatCurrency(cents) {
                    const wholeRupiah = cents / 100n;
                    const fractionalRupiah = String(cents % 100n).padStart(2, '0');
                    return `Rp ${integerFormatter.format(wholeRupiah)},${fractionalRupiah}`;
                }

                function renumberRows() {
                    document.querySelectorAll('[data-rab-panel]').forEach(panel => {
                        panel.querySelectorAll('[data-rab-row]').forEach((row, index) => {
                            row.querySelector('[data-row-number]').textContent = index + 1;
                            row.querySelector('[data-row-order]').value = index;
                        });
                    });
                }

                function updateTotals() {
                    let grandTotal = 0n;
                    document.querySelectorAll('[data-rab-panel]').forEach(panel => {
                        let subtotal = 0n;
                        panel.querySelectorAll('[data-rab-amount]').forEach(input => {
                            const validAmount = parseCents(input.value);
                            subtotal += validAmount;
                            input.closest('td').querySelector('[data-rab-currency]').textContent = formatCurrency(validAmount);
                        });
                        grandTotal += subtotal;
                        const menuKey = panel.dataset.rabPanel;
                        document.querySelector(`[data-menu-subtotal="${menuKey}"]`).textContent = formatCurrency(subtotal);
                    });
                    document.getElementById('rab-grand-total').textContent = formatCurrency(grandTotal);
                    document.getElementById('rab-total-inline').textContent = formatCurrency(grandTotal);
                }

                function addRow(menuKey) {
                    const body = document.querySelector(`[data-rab-rows="${menuKey}"]`);
                    const token = `${menuKey}_${Date.now()}_${Math.random().toString(36).slice(2)}`;
                    const row = document.createElement('tr');
                    row.dataset.rabRow = '';
                    row.innerHTML = `<td class="px-5 py-3 text-slate-500" data-row-number></td><td class="px-5 py-3"><input type="hidden" name="items[${token}][menu_key]" value="${menuKey}"><input type="hidden" name="items[${token}][urutan]" value="0" data-row-order><input name="items[${token}][uraian_pekerjaan]" required maxlength="500" class="w-full rounded-lg border-slate-300 text-sm" placeholder="Uraian pekerjaan"></td><td class="px-5 py-3"><input name="items[${token}][nominal_biaya]" type="number" min="0" max="9999999999999999.99" step="0.01" value="0.00" required data-rab-amount class="w-full rounded-lg border-slate-300 text-right text-sm tabular-nums"><p data-rab-currency class="mt-1 text-right text-xs text-slate-500"></p></td><td class="px-5 py-3 text-right"><button type="button" data-remove-rab-row class="rounded-lg px-2 py-1 text-xs font-semibold text-red-600 hover:bg-red-50" aria-label="Hapus uraian">Hapus</button></td>`;
                    body.append(row);
                    row.querySelector('[data-remove-rab-row]').addEventListener('click', () => removeRow(row));
                    row.querySelector('[data-rab-amount]').addEventListener('input', updateTotals);
                    renumberRows();
                    updateTotals();
                    row.querySelector('input[name$="[uraian_pekerjaan]"]').focus();
                }

                function removeRow(row) {
                    const idInput = row.querySelector('input[name$="[id]"]');
                    if (idInput) {
                        const deletedId = document.createElement('input');
                        deletedId.type = 'hidden';
                        deletedId.name = 'deleted_ids[]';
                        deletedId.value = idInput.value;
                        form.append(deletedId);
                    }
                    row.remove();
                    renumberRows();
                    updateTotals();
                }

                document.querySelectorAll('[data-rab-tab]').forEach(button => {
                    button.addEventListener('click', () => {
                        document.querySelectorAll('[data-rab-tab]').forEach(tab => {
                            const active = tab === button;
                            tab.setAttribute('aria-selected', String(active));
                            tab.classList.toggle('bg-[#142D50]', active);
                            tab.classList.toggle('text-white', active);
                            tab.classList.toggle('bg-slate-100', !active);
                            tab.classList.toggle('text-slate-600', !active);
                        });
                        document.querySelectorAll('[data-rab-panel]').forEach(panel => panel.classList.toggle('hidden', panel.dataset.rabPanel !== button.dataset.rabTab));
                    });
                });

                document.querySelectorAll('[data-rab-row]').forEach(row => {
                    row.querySelector('[data-remove-rab-row]')?.addEventListener('click', () => removeRow(row));
                    row.querySelector('[data-rab-amount]')?.addEventListener('input', updateTotals);
                });
                addButton?.addEventListener('click', () => addRow(document.querySelector('[data-rab-tab][aria-selected="true"]')?.dataset.rabTab ?? 'menu_1'));
                renumberRows();
                updateTotals();
            })();
        </script>
    @endif
</x-app-layout>
