<?php

namespace App\Http\Controllers;

use App\Models\KurvaSWeeklyEntry;
use App\Models\LaporanPengawasan;
use App\Models\ProgressProyek;
use App\Models\Proyek;
use App\Models\Rab;
use App\Models\RabItem;
use App\Services\KurvaSService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KurvaSController extends Controller
{
    private const MENU_KEYS = ['menu_1', 'menu_2', 'menu_3', 'menu_4'];

    public function __construct(private readonly KurvaSService $kurvaS) {}

    public function show(Proyek $proyek): View
    {
        Gate::authorize('view', $proyek);
        $proyek->load(['klien', 'jenisPekerjaan']);
        $curve = $this->kurvaS->forProject($proyek);
        $curve['reportName'] = $this->reportName($proyek);
        $requestedWeek = request()->integer('week_number', $curve['currentWeek'] ?: 1);

        return view('kurva-s.show', [
            'proyek' => $proyek,
            'curve' => $curve,
            'activeWeek' => max(1, min(max(1, $curve['totalWeeks']), $requestedWeek)),
            'canManageItems' => Gate::allows('manageRab', $proyek),
            'canInputProgress' => Gate::allows('create', ProgressProyek::class) && $curve['weightsAvailable'],
            'rabLocked' => $this->isRabLocked($curve['rab']),
        ]);
    }

    public function storeItem(Request $request, Proyek $proyek): RedirectResponse
    {
        Gate::authorize('manageRab', $proyek);
        $this->ensureSchemaAvailable();
        $validated = $request->validate([
            'menu_key' => ['required', Rule::in(self::MENU_KEYS)],
            'parent_item_id' => ['nullable', 'integer'],
            'is_category' => ['required', 'boolean'],
            'uraian_pekerjaan' => ['required', 'string', 'max:500'],
            'nominal_biaya' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999999.99'],
            'volume' => ['nullable', 'numeric', 'min:0', 'max:99999999999999.9999'],
            'satuan' => ['nullable', 'string', 'max:50'],
            'urutan' => ['nullable', 'integer', 'min:0'],
        ]);
        $isCategory = (bool) $validated['is_category'];

        DB::transaction(function () use ($request, $proyek, $validated, $isCategory): void {
            $project = Proyek::query()->lockForUpdate()->findOrFail($proyek->getKey());
            Gate::authorize('manageRab', $project);
            $rab = Rab::query()->firstOrCreate(
                ['proyek_id' => $project->getKey()],
                ['created_by' => $request->user()->getKey(), 'updated_by' => $request->user()->getKey()]
            );
            $rab = Rab::query()->whereKey($rab->getKey())->lockForUpdate()->firstOrFail();
            $this->ensureRabEditable($rab);
            $parent = $this->validatedParent($rab, $validated['parent_item_id'] ?? null, $validated['menu_key'], $isCategory);

            RabItem::query()->create([
                'rab_id' => $rab->getKey(),
                'menu_key' => $validated['menu_key'],
                'parent_item_id' => $parent?->getKey(),
                'is_category' => $isCategory,
                'uraian_pekerjaan' => trim($validated['uraian_pekerjaan']),
                'nominal_biaya' => $isCategory ? 0 : ($validated['nominal_biaya'] ?? 0),
                'volume' => $isCategory ? null : ($validated['volume'] ?? null),
                'satuan' => $isCategory ? null : ($validated['satuan'] ?? null),
                'urutan' => $validated['urutan'] ?? 0,
                'created_by' => $request->user()->getKey(),
                'updated_by' => $request->user()->getKey(),
            ]);

            $rab->forceFill([
                'updated_by' => $request->user()->getKey(),
                'status_pengajuan' => 'draft',
                'status_validasi' => 'pending',
                'catatan_validasi' => null,
                'submitted_by' => null,
                'submitted_at' => null,
                'validated_by' => null,
                'validated_at' => null,
            ])->save();
        });

        return back()->with('success', 'Uraian pekerjaan berhasil ditambahkan.');
    }

    public function updateItem(Request $request, Proyek $proyek, RabItem $item): RedirectResponse
    {
        Gate::authorize('manageRab', $proyek);
        $this->ensureSchemaAvailable();
        $validated = $request->validate([
            'menu_key' => ['required', Rule::in(self::MENU_KEYS)],
            'parent_item_id' => ['nullable', 'integer'],
            'is_category' => ['required', 'boolean'],
            'uraian_pekerjaan' => ['required', 'string', 'max:500'],
            'nominal_biaya' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999999.99'],
            'volume' => ['nullable', 'numeric', 'min:0', 'max:99999999999999.9999'],
            'satuan' => ['nullable', 'string', 'max:50'],
            'urutan' => ['nullable', 'integer', 'min:0'],
        ]);
        $isCategory = (bool) $validated['is_category'];

        DB::transaction(function () use ($request, $proyek, $item, $validated, $isCategory): void {
            $project = Proyek::query()->lockForUpdate()->findOrFail($proyek->getKey());
            Gate::authorize('manageRab', $project);
            $rab = Rab::query()->where('proyek_id', $project->getKey())->lockForUpdate()->firstOrFail();
            $this->ensureRabEditable($rab);
            $ownedItem = RabItem::query()->where('rab_id', $rab->getKey())->whereKey($item->getKey())->lockForUpdate()->firstOrFail();
            $parent = $this->validatedParent($rab, $validated['parent_item_id'] ?? null, $validated['menu_key'], $isCategory);

            if ($isCategory && $ownedItem->weeklyEntries()->exists()) {
                throw ValidationException::withMessages(['is_category' => 'Uraian dengan input mingguan tersimpan tidak dapat diubah menjadi kategori.']);
            }
            if ($isCategory && $ownedItem->children()->exists()) {
                throw ValidationException::withMessages(['is_category' => 'Kategori yang sudah memiliki uraian turunan tidak dapat diubah menjadi uraian biasa.']);
            }

            $ownedItem->fill([
                'menu_key' => $validated['menu_key'],
                'parent_item_id' => $parent?->getKey(),
                'is_category' => $isCategory,
                'uraian_pekerjaan' => trim($validated['uraian_pekerjaan']),
                'nominal_biaya' => $isCategory ? 0 : ($validated['nominal_biaya'] ?? 0),
                'volume' => $isCategory ? null : ($validated['volume'] ?? null),
                'satuan' => $isCategory ? null : ($validated['satuan'] ?? null),
                'urutan' => $validated['urutan'] ?? 0,
                'updated_by' => $request->user()->getKey(),
            ])->save();

            $rab->forceFill([
                'updated_by' => $request->user()->getKey(),
                'status_pengajuan' => 'draft',
                'status_validasi' => 'pending',
                'catatan_validasi' => null,
                'submitted_by' => null,
                'submitted_at' => null,
                'validated_by' => null,
                'validated_at' => null,
            ])->save();
        });

        return back()->with('success', 'Uraian pekerjaan berhasil diperbarui.');
    }

    public function destroyItem(Proyek $proyek, RabItem $item): RedirectResponse
    {
        Gate::authorize('manageRab', $proyek);
        $this->ensureSchemaAvailable();

        DB::transaction(function () use ($proyek, $item): void {
            $project = Proyek::query()->lockForUpdate()->findOrFail($proyek->getKey());
            Gate::authorize('manageRab', $project);
            $rab = Rab::query()->where('proyek_id', $project->getKey())->lockForUpdate()->firstOrFail();
            $this->ensureRabEditable($rab);
            $ownedItem = RabItem::query()->where('rab_id', $rab->getKey())->whereKey($item->getKey())->lockForUpdate()->firstOrFail();

            if ($ownedItem->children()->exists() || $ownedItem->weeklyEntries()->exists()) {
                abort(409, 'Uraian tidak dapat dihapus karena memiliki uraian turunan atau riwayat input mingguan.');
            }

            $ownedItem->delete();
            $rab->forceFill(['updated_by' => request()->user()->getKey()])->save();
        });

        return back()->with('success', 'Uraian pekerjaan berhasil dihapus.');
    }

    public function storeWeekly(Request $request, Proyek $proyek): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', ProgressProyek::class);
        Gate::authorize('view', $proyek);
        $this->ensureSchemaAvailable();

        $weekCount = $this->kurvaS->weekCount($proyek);
        $validated = $request->validate([
            'week_number' => ['required', 'integer', 'min:1', 'max:'.max(1, $weekCount)],
            'entries' => ['required', 'array', 'min:1', 'max:1000'],
            'entries.*.planned_percentage' => ['nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,4'],
            'entries.*.actual_percentage' => ['nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,4'],
            'entries.*.note' => ['nullable', 'string', 'max:2000'],
        ]);
        $weekNumber = (int) $validated['week_number'];
        if ($weekNumber > $weekCount || $weekCount < 1) {
            throw ValidationException::withMessages(['week_number' => 'Minggu yang dipilih berada di luar periode proyek.']);
        }

        DB::transaction(function () use ($request, $proyek, $validated, $weekNumber): void {
            $project = Proyek::query()->lockForUpdate()->findOrFail($proyek->getKey());
            Gate::authorize('view', $project);
            $rab = Rab::query()->where('proyek_id', $project->getKey())->lockForUpdate()->firstOrFail();
            $leafItems = $rab->items()->where('is_category', false)->get(['id', 'nominal_biaya']);
            if ($leafItems->isEmpty()
                || $leafItems->sum(fn (RabItem $item): float => (float) $item->nominal_biaya) <= 0
                || $leafItems->contains(fn (RabItem $item): bool => (float) $item->nominal_biaya <= 0)) {
                throw ValidationException::withMessages([
                    'entries' => 'Masukkan biaya RAB positif pada setiap uraian pekerjaan sebelum menginput progres berbobot.',
                ]);
            }

            $items = $rab->items()
                ->where('is_category', false)
                ->whereIn('id', array_map('intval', array_keys($validated['entries'])))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($items->count() !== count($validated['entries'])) {
                abort(404, 'Satu atau beberapa uraian pekerjaan tidak ditemukan pada proyek ini.');
            }

            foreach ($validated['entries'] as $itemId => $entryData) {
                $item = $items->get((int) $itemId);
                $otherEntries = KurvaSWeeklyEntry::query()
                    ->where('rab_item_id', $item->getKey())
                    ->where('week_number', '<>', $weekNumber)
                    ->get(['planned_percentage', 'actual_percentage']);
                $currentEntry = KurvaSWeeklyEntry::query()
                    ->where('rab_item_id', $item->getKey())
                    ->where('week_number', $weekNumber)
                    ->lockForUpdate()
                    ->first();
                foreach ([
                    'planned_percentage' => 'Akumulasi rencana uraian pekerjaan tidak boleh melebihi 100%.',
                    'actual_percentage' => 'Akumulasi realisasi uraian pekerjaan tidak boleh melebihi 100%.',
                ] as $field => $message) {
                    if (! array_key_exists($field, $entryData)) {
                        continue;
                    }

                    $total = (float) $otherEntries->sum(fn (KurvaSWeeklyEntry $entry): float => (float) ($entry->{$field} ?? 0));
                    $total += (float) ($entryData[$field] ?? 0);
                    if ($total > 100.0000001) {
                        throw ValidationException::withMessages(["entries.{$itemId}.{$field}" => $message]);
                    }
                }

                $entry = $currentEntry ?? new KurvaSWeeklyEntry([
                    'rab_item_id' => $item->getKey(),
                    'week_number' => $weekNumber,
                    'proyek_id' => $project->getKey(),
                ]);
                $entry->fill(array_intersect_key($entryData, array_flip([
                    'planned_percentage',
                    'actual_percentage',
                    'note',
                ])));
                $entry->user_id = $request->user()->getKey();
                $entry->save();
            }
        });

        if ($request->expectsJson()) {
            $curve = $this->kurvaS->forProject($proyek->fresh());

            return response()->json([
                'message' => 'Input rencana dan realisasi Kurva S untuk M'.$weekNumber.' berhasil disimpan.',
                'week' => $weekNumber,
                'plannedCumulative' => $curve['plannedCumulative'],
                'actualCumulative' => $curve['actualCumulative'],
                'deviation' => $curve['deviation'],
            ]);
        }

        return back()->with('success', 'Input rencana dan realisasi Kurva S untuk M'.$weekNumber.' berhasil disimpan.');
    }

    public function extendWeek(Proyek $proyek): RedirectResponse
    {
        Gate::authorize('create', ProgressProyek::class);
        Gate::authorize('view', $proyek);
        $this->ensureSchemaAvailable();

        $rab = Rab::query()->where('proyek_id', $proyek->getKey())->firstOrFail();
        $items = $rab->items()->where('is_category', false)->get(['id']);
        abort_unless($items->isNotEmpty(), 422, 'Tambahkan uraian pekerjaan sebelum menambah minggu.');

        $weekNumber = $this->kurvaS->weekCount($proyek) + 1;
        abort_if($weekNumber > 5200, 422, 'Jumlah minggu proyek melebihi batas aman.');

        foreach ($items as $item) {
            KurvaSWeeklyEntry::query()->firstOrCreate([
                'proyek_id' => $proyek->getKey(),
                'rab_item_id' => $item->getKey(),
                'week_number' => $weekNumber,
            ]);
        }

        return back()->with('success', 'Minggu M'.$weekNumber.' berhasil ditambahkan.');
    }

    public function exportExcel(Proyek $proyek): StreamedResponse
    {
        Gate::authorize('view', $proyek);
        $proyek->load(['klien', 'jenisPekerjaan']);
        $curve = $this->kurvaS->forProject($proyek);
        $curve['reportName'] = $this->reportName($proyek);
        abort_unless($curve['hasWorkItems'], 422, 'Belum ada uraian pekerjaan untuk diekspor.');

        $spreadsheet = $this->buildWorkbook($proyek, $curve);

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->setIncludeCharts(true);
            $writer->setPreCalculateFormulas(false);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'kurva-s-'.now()->format('Ymd-His').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportPdf(Proyek $proyek): Response
    {
        Gate::authorize('view', $proyek);
        $proyek->load(['klien', 'jenisPekerjaan']);
        $curve = $this->kurvaS->forProject($proyek);
        $curve['reportName'] = $this->reportName($proyek);
        abort_unless($curve['hasWorkItems'], 422, 'Belum ada uraian pekerjaan untuk diekspor.');

        return Pdf::loadView('kurva-s.pdf', [
            'proyek' => $proyek,
            'curve' => $curve,
            'chartSvg' => $this->chartSvg($curve),
        ])->setPaper('a3', 'landscape')
            ->download('kurva-s-'.now()->format('Ymd-His').'.pdf');
    }

    private function ensureSchemaAvailable(): void
    {
        abort_unless($this->kurvaS->schemaAvailable(), 503, 'Schema RAB dan input mingguan Kurva S belum tersedia. Terapkan migration terkait terlebih dahulu.');
    }

    private function reportName(Proyek $project): ?string
    {
        if (! Schema::hasTable('laporan_pengawasans') || ! Schema::hasColumn('laporan_pengawasans', 'nama_laporan')) {
            return null;
        }

        return LaporanPengawasan::query()
            ->whereBelongsTo($project, 'proyek')
            ->latest('periode_mulai')
            ->value('nama_laporan');
    }

    private function isRabLocked(?Rab $rab): bool
    {
        return $rab !== null
            && $rab->status_pengajuan === 'submitted'
            && ! in_array($rab->status_validasi, ['revision_required', 'rejected'], true);
    }

    private function ensureRabEditable(Rab $rab): void
    {
        abort_if($this->isRabLocked($rab), 409, 'RAB yang sedang atau sudah divalidasi tidak dapat diubah sebelum diminta revisi.');
    }

    private function validatedParent(Rab $rab, mixed $parentId, string $menuKey, bool $isCategory): ?RabItem
    {
        if ($parentId === null || $parentId === '') {
            return null;
        }
        if ($isCategory) {
            throw ValidationException::withMessages(['parent_item_id' => 'Kategori pekerjaan hanya dapat berada pada tingkat teratas.']);
        }

        $parent = RabItem::query()
            ->where('rab_id', $rab->getKey())
            ->whereKey((int) $parentId)
            ->where('is_category', true)
            ->where('menu_key', $menuKey)
            ->first();
        if ($parent === null) {
            throw ValidationException::withMessages(['parent_item_id' => 'Pilih kategori yang valid pada kelompok pekerjaan yang sama.']);
        }

        return $parent;
    }

    /**
     * @param  array<string, mixed>  $curve
     */
    private function buildWorkbook(Proyek $project, array $curve): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Kurva S');
        $weeks = $curve['weeks'];
        $lastColumnIndex = 9 + (count($weeks) * 2);
        $lastColumn = Coordinate::stringFromColumnIndex($lastColumnIndex);
        $startDate = $project->tanggal_mulai ? CarbonImmutable::parse($project->tanggal_mulai)->format('d/m/Y') : '';
        $endDate = $project->tanggal_selesai ? CarbonImmutable::parse($project->tanggal_selesai)->format('d/m/Y') : '';

        $identity = [
            ['Nama Laporan', $curve['reportName'] ?? 'Belum tersedia'],
            ['Nama Proyek', $project->nama_proyek],
            ['Client / Instansi', $project->klien?->nama_klien ?? ''],
            ['Kabupaten / Kota', $project->getAttribute('kabupaten_kota') ?? ''],
            ['Provinsi', $project->getAttribute('provinsi') ?? ''],
            ['Alamat / Lokasi', $project->lokasi ?? $project->klien?->alamat ?? ''],
            ['Jenis Pekerjaan', $project->jenisPekerjaan?->nama_pekerjaan ?? ''],
            ['Periode Pekerjaan', trim($startDate.' - '.$endDate)],
            ['Nilai Kontrak', (float) ($project->nilai_kontrak ?? 0)],
        ];
        foreach ($identity as $index => [$label, $value]) {
            $row = $index + 1;
            $sheet->setCellValue("A{$row}", $label);
            $sheet->setCellValueExplicit("B{$row}", $value, is_numeric($value) && $label === 'Nilai Kontrak' ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
        }
        $sheet->mergeCells("B1:{$lastColumn}1");
        $headerRow = count($identity) + 2;
        $sheet->setCellValue("A{$headerRow}", 'No.');
        $sheet->setCellValue("B{$headerRow}", 'Uraian Pekerjaan');
        $sheet->setCellValue("C{$headerRow}", 'Total Biaya (Rp)');
        $sheet->setCellValue("D{$headerRow}", 'Bobot (%)');
        $sheet->setCellValue("E{$headerRow}", 'Volume');
        $sheet->setCellValue("F{$headerRow}", 'Satuan');
        $firstWeekColumn = 7;
        $monthGroups = [];

        foreach ($weeks as $index => $week) {
            $columnIndex = $firstWeekColumn + ($index * 2);
            $monthKey = $week['start']->format('Y-m');
            $monthGroups[$monthKey]['start'] ??= $columnIndex;
            $monthGroups[$monthKey]['end'] = $columnIndex + 1;
            $monthGroups[$monthKey]['label'] = $week['start']->translatedFormat('F Y');
        }
        foreach ($monthGroups as $group) {
            $monthStart = $this->columnLetter($group['start']);
            $monthEnd = $this->columnLetter($group['end']);
            $sheet->mergeCells("{$monthStart}{$headerRow}:{$monthEnd}{$headerRow}");
            $sheet->setCellValue("{$monthStart}{$headerRow}", $group['label']);
        }
        $weekHeaderRow = $headerRow + 1;
        $subHeaderRow = $weekHeaderRow + 1;
        foreach ($weeks as $index => $week) {
            $columnIndex = $firstWeekColumn + ($index * 2);
            $weekStart = $this->columnLetter($columnIndex);
            $weekEnd = $this->columnLetter($columnIndex + 1);
            $sheet->mergeCells("{$weekStart}{$weekHeaderRow}:{$weekEnd}{$weekHeaderRow}");
            $sheet->setCellValue("{$weekStart}{$weekHeaderRow}", $week['label']);
            $sheet->setCellValue("{$weekStart}{$subHeaderRow}", 'Rencana');
            $sheet->setCellValue("{$weekEnd}{$subHeaderRow}", 'Realisasi');
        }
        $sheet->mergeCells("A{$headerRow}:A{$subHeaderRow}");
        $sheet->mergeCells("B{$headerRow}:B{$subHeaderRow}");
        $sheet->mergeCells("C{$headerRow}:C{$subHeaderRow}");
        $sheet->mergeCells("D{$headerRow}:D{$subHeaderRow}");
        $sheet->mergeCells("E{$headerRow}:E{$subHeaderRow}");
        $sheet->mergeCells("F{$headerRow}:F{$subHeaderRow}");
        $summaryColumn = $firstWeekColumn + (count($weeks) * 2);
        foreach ([
            $summaryColumn => 'Bobot Progres (%)',
            $summaryColumn + 1 => 'Volume Progres',
            $summaryColumn + 2 => 'Keterangan',
        ] as $columnIndex => $title) {
            $column = $this->columnLetter($columnIndex);
            $sheet->mergeCells("{$column}{$headerRow}:{$column}{$subHeaderRow}");
            $sheet->setCellValue("{$column}{$headerRow}", $title);
        }

        $firstDataRow = $subHeaderRow + 1;
        $rowNumber = $firstDataRow;
        $itemNumber = 0;
        $groupStarts = [];
        foreach ($curve['rows'] as $row) {
            $sheet->setCellValue("B{$rowNumber}", $row['label']);
            if ($row['type'] === 'group') {
                $groupStarts[$rowNumber] = true;
            }
            if ($row['type'] === 'item') {
                $itemNumber++;
                $item = $row['item'];
                $sheet->setCellValue("A{$rowNumber}", $itemNumber);
                $sheet->setCellValue("C{$rowNumber}", (float) $item->nominal_biaya);
                $sheet->setCellValue("E{$rowNumber}", (float) ($item->volume ?? 0));
                $sheet->setCellValue("F{$rowNumber}", $item->satuan ?? '');
                foreach ($weeks as $index => $week) {
                    $entry = $curve['itemEntries'][$item->getKey()][$week['number']] ?? null;
                    $planColumn = Coordinate::stringFromColumnIndex($firstWeekColumn + ($index * 2));
                    $actualColumn = Coordinate::stringFromColumnIndex($firstWeekColumn + ($index * 2) + 1);
                    $sheet->setCellValue("{$planColumn}{$rowNumber}", $entry?->planned_percentage === null ? null : (float) $entry->planned_percentage);
                    $sheet->setCellValue("{$actualColumn}{$rowNumber}", $entry?->actual_percentage === null ? null : (float) $entry->actual_percentage);
                }
            }
            $rowNumber++;
        }
        $totalRow = $rowNumber;
        $lastDataRow = $totalRow - 1;
        $sheet->setCellValue("B{$totalRow}", 'TOTAL KESELURUHAN');
        $sheet->setCellValue("C{$totalRow}", "=SUMIF(A{$firstDataRow}:A{$lastDataRow},\">0\",C{$firstDataRow}:C{$lastDataRow})");

        foreach ($curve['rows'] as $offset => $row) {
            $currentRow = $firstDataRow + $offset;
            $rowType = $row['type'];
            if ($rowType === 'item') {
                $sheet->setCellValue("D{$currentRow}", "=IFERROR(C{$currentRow}/C{$totalRow}*100,0)");
                $actualColumns = [];
                foreach ($weeks as $index => $week) {
                    $actualColumns[] = Coordinate::stringFromColumnIndex($firstWeekColumn + ($index * 2) + 1)."{$currentRow}";
                }
                $actualSum = $actualColumns === [] ? '0' : 'SUM('.implode(',', $actualColumns).')';
                $sheet->setCellValue($this->columnLetter($summaryColumn).$currentRow, "=D{$currentRow}*MIN(100,{$actualSum})/100");
                $sheet->setCellValue(
                    $this->columnLetter($summaryColumn + 1).$currentRow,
                    $item->volume !== null && filled($item->satuan)
                        ? "=IFERROR(E{$currentRow}*MIN(100,{$actualSum})/100,0)"
                        : null,
                );
                $sheet->setCellValue($this->columnLetter($summaryColumn + 2).$currentRow, $row['note'] ?? '');

                continue;
            }

            $rangeStart = $currentRow + 1;
            $nextGroupStart = null;
            if ($rowType === 'group') {
                foreach (array_keys($groupStarts) as $groupStart) {
                    if ($groupStart > $currentRow) {
                        $nextGroupStart = $groupStart;
                        break;
                    }
                }
            }
            if ($rowType === 'group') {
                $rangeEnd = ($nextGroupStart ?? $totalRow) - 1;
            } else {
                $rangeEnd = $currentRow;
                while (isset($curve['rows'][$offset + 1 + ($rangeEnd - $currentRow)]) && $curve['rows'][$offset + 1 + ($rangeEnd - $currentRow)]['type'] === 'item') {
                    $rangeEnd++;
                }
            }
            $rangeEnd = min($lastDataRow, $rangeEnd);
            if ($rangeEnd < $rangeStart) {
                $sheet->setCellValue("C{$currentRow}", 0);
                $sheet->setCellValue("D{$currentRow}", 0);
                $sheet->setCellValue($this->columnLetter($summaryColumn).$currentRow, 0);
                $sheet->setCellValue($this->columnLetter($summaryColumn + 1).$currentRow, 0);

                continue;
            }
            $sheet->setCellValue("C{$currentRow}", "=SUMIF(A{$rangeStart}:A{$rangeEnd},\">0\",C{$rangeStart}:C{$rangeEnd})");
            $sheet->setCellValue("D{$currentRow}", "=IFERROR(C{$currentRow}/C{$totalRow}*100,0)");
            foreach ($weeks as $index => $week) {
                $planColumn = Coordinate::stringFromColumnIndex($firstWeekColumn + ($index * 2));
                $actualColumn = Coordinate::stringFromColumnIndex($firstWeekColumn + ($index * 2) + 1);
                $criterion = '($A'.$rangeStart.':$A'.$rangeEnd.'>0)';
                $sheet->setCellValue("{$planColumn}{$currentRow}", "=IFERROR(SUMPRODUCT({$criterion},\$C{$rangeStart}:\$C{$rangeEnd},{$planColumn}{$rangeStart}:{$planColumn}{$rangeEnd})/C{$currentRow},0)");
                $sheet->setCellValue("{$actualColumn}{$currentRow}", "=IFERROR(SUMPRODUCT({$criterion},\$C{$rangeStart}:\$C{$rangeEnd},{$actualColumn}{$rangeStart}:{$actualColumn}{$rangeEnd})/C{$currentRow},0)");
            }
            $actualColumns = [];
            foreach ($weeks as $index => $week) {
                $actualColumns[] = $this->columnLetter($firstWeekColumn + ($index * 2) + 1)."{$currentRow}";
            }
            $cumulativeActual = $actualColumns === [] ? '0' : 'MIN(100,SUM('.implode(',', $actualColumns).'))';
            $sheet->setCellValue($this->columnLetter($summaryColumn).$currentRow, "=D{$currentRow}*{$cumulativeActual}/100");
            $volumeProgressColumn = $this->columnLetter($summaryColumn + 1);
            $sheet->setCellValue(
                $volumeProgressColumn.$currentRow,
                $row['volumeUnit'] === null
                    ? null
                    : "=SUMIF(A{$rangeStart}:A{$rangeEnd},\">0\",{$volumeProgressColumn}{$rangeStart}:{$volumeProgressColumn}{$rangeEnd})",
            );
            $sheet->setCellValue($this->columnLetter($summaryColumn + 2).$currentRow, $row['note'] ?? '');
        }

        $sheet->setCellValue("D{$totalRow}", "=IFERROR(SUMIF(A{$firstDataRow}:A{$lastDataRow},\">0\",D{$firstDataRow}:D{$lastDataRow}),0)");
        foreach ($weeks as $index => $week) {
            $planColumn = Coordinate::stringFromColumnIndex($firstWeekColumn + ($index * 2));
            $actualColumn = Coordinate::stringFromColumnIndex($firstWeekColumn + ($index * 2) + 1);
            $sheet->setCellValue("{$planColumn}{$totalRow}", "=IFERROR(SUMPRODUCT((\$A{$firstDataRow}:\$A{$lastDataRow}>0),\$C{$firstDataRow}:\$C{$lastDataRow},{$planColumn}{$firstDataRow}:{$planColumn}{$lastDataRow})/\$C{$totalRow},0)");
            $sheet->setCellValue("{$actualColumn}{$totalRow}", "=IFERROR(SUMPRODUCT((\$A{$firstDataRow}:\$A{$lastDataRow}>0),\$C{$firstDataRow}:\$C{$lastDataRow},{$actualColumn}{$firstDataRow}:{$actualColumn}{$lastDataRow})/\$C{$totalRow},0)");
        }
        $summaryColumnLetter = $this->columnLetter($summaryColumn);
        $volumeProgressColumn = $this->columnLetter($summaryColumn + 1);
        $sheet->setCellValue($summaryColumnLetter.$totalRow, "=SUMIF(A{$firstDataRow}:A{$lastDataRow},\">0\",{$summaryColumnLetter}{$firstDataRow}:{$summaryColumnLetter}{$lastDataRow})");
        $sheet->setCellValue($volumeProgressColumn.$totalRow, "=SUMIF(A{$firstDataRow}:A{$lastDataRow},\">0\",{$volumeProgressColumn}{$firstDataRow}:{$volumeProgressColumn}{$lastDataRow})");

        $sheet->getStyle("A{$headerRow}:{$lastColumn}{$subHeaderRow}")->getFont()->setBold(true);
        $sheet->getStyle("A{$headerRow}:{$lastColumn}{$subHeaderRow}")->getFill()->setFillType('solid')->getStartColor()->setRGB('142D50');
        $sheet->getStyle("A{$headerRow}:{$lastColumn}{$subHeaderRow}")->getFont()->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("A{$totalRow}:{$lastColumn}{$totalRow}")->getFont()->setBold(true);
        $sheet->getStyle("A{$firstDataRow}:{$lastColumn}{$totalRow}")->getBorders()->getAllBorders()->setBorderStyle('thin')->getColor()->setRGB('AAB7C7');
        $sheet->getStyle("C1:C{$totalRow}")->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle("C{$firstDataRow}:C{$totalRow}")->getNumberFormat()->setFormatCode('"Rp" #,##0.00');
        $sheet->getStyle("D{$firstDataRow}:D{$totalRow}")->getNumberFormat()->setFormatCode('0.00"%"');
        $sheet->getStyle("E{$firstDataRow}:E{$lastDataRow}")->getNumberFormat()->setFormatCode('#,##0.0000');
        foreach ($weeks as $index => $week) {
            $planColumn = $this->columnLetter($firstWeekColumn + ($index * 2));
            $actualColumn = $this->columnLetter($firstWeekColumn + ($index * 2) + 1);
            $sheet->getStyle("{$planColumn}{$firstDataRow}:{$actualColumn}{$totalRow}")->getNumberFormat()->setFormatCode('0.00"%"');
            $sheet->getStyle("{$planColumn}{$firstDataRow}:{$planColumn}{$totalRow}")->getFill()->setFillType('solid')->getStartColor()->setRGB('EAF1FF');
            $sheet->getStyle("{$actualColumn}{$firstDataRow}:{$actualColumn}{$totalRow}")->getFill()->setFillType('solid')->getStartColor()->setRGB('E9F6F1');
        }
        $sheet->freezePane('G'.$firstDataRow);
        $sheet->setAutoFilter("A{$subHeaderRow}:{$lastColumn}{$totalRow}");
        $sheet->getColumnDimension('A')->setWidth(7);
        $sheet->getColumnDimension('B')->setWidth(42);
        $sheet->getColumnDimension('C')->setWidth(20);
        $sheet->getColumnDimension('D')->setWidth(12);
        $sheet->getColumnDimension('E')->setWidth(14);
        $sheet->getColumnDimension('F')->setWidth(12);
        for ($column = $firstWeekColumn; $column <= $lastColumnIndex; $column++) {
            $sheet->getColumnDimension($this->columnLetter($column))->setWidth(14);
        }
        $sheet->getRowDimension($headerRow)->setRowHeight(26);
        $sheet->getRowDimension($weekHeaderRow)->setRowHeight(22);
        $sheet->getRowDimension($subHeaderRow)->setRowHeight(22);

        $chartSheet = $spreadsheet->createSheet();
        $chartSheet->setTitle('Ringkasan Kurva S');
        $chartSheet->fromArray([['Minggu', 'Rencana Kumulatif', 'Realisasi Kumulatif', 'Deviasi']], null, 'A1');
        foreach ($weeks as $index => $week) {
            $row = $index + 2;
            $chartSheet->setCellValue("A{$row}", $week['label']);
            $chartSheet->setCellValue("B{$row}", "='Kurva S'!".$this->columnLetter($firstWeekColumn + ($index * 2)).$totalRow);
            $chartSheet->setCellValue("C{$row}", "='Kurva S'!".$this->columnLetter($firstWeekColumn + ($index * 2) + 1).$totalRow);
            $chartSheet->setCellValue("D{$row}", "=C{$row}-B{$row}");
            if ($index > 0) {
                $chartSheet->setCellValue("B{$row}", '=B'.($row - 1)."+'Kurva S'!".$this->columnLetter($firstWeekColumn + ($index * 2)).$totalRow);
                $chartSheet->setCellValue("C{$row}", '=C'.($row - 1)."+'Kurva S'!".$this->columnLetter($firstWeekColumn + ($index * 2) + 1).$totalRow);
            }
        }
        $chartSheet->getStyle('B2:D'.max(2, count($weeks) + 1))->getNumberFormat()->setFormatCode('0.00"%"');
        if ($weeks !== []) {
            $dataSeries = new DataSeries(
                DataSeries::TYPE_LINECHART,
                DataSeries::GROUPING_STANDARD,
                range(0, 2),
                [new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "'Ringkasan Kurva S'!\$B\$1:\$D\$1", null, 3)],
                [new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "'Ringkasan Kurva S'!\$A\$2:\$A\$".(count($weeks) + 1), null, count($weeks))],
                [
                    new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, "'Ringkasan Kurva S'!\$B\$2:\$B\$".(count($weeks) + 1), null, count($weeks), null, null, '2864D9'),
                    new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, "'Ringkasan Kurva S'!\$C\$2:\$C\$".(count($weeks) + 1), null, count($weeks), null, null, '16836D'),
                    new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, "'Ringkasan Kurva S'!\$D\$2:\$D\$".(count($weeks) + 1), null, count($weeks), null, null, 'D99018'),
                ],
                null,
                false,
                DataSeries::STYLE_LINEMARKER,
            );
            $chart = new Chart('kurva-s-chart', new Title('Kurva S Proyek'), new Legend(Legend::POSITION_BOTTOM), new PlotArea(null, [$dataSeries]));
            $chart->setTopLeftPosition('F2');
            $chart->setBottomRightPosition('N20');
            $chartSheet->addChart($chart);
        }
        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    private function chartSvg(array $curve): string
    {
        $width = 900;
        $height = 240;
        $padding = 30;
        $count = count($curve['weeks']);
        if ($count === 0) {
            return '<svg xmlns="http://www.w3.org/2000/svg" width="900" height="240"></svg>';
        }

        $points = [];
        foreach ([
            'plannedCumulative' => '#2864D9',
            'actualCumulative' => '#16836D',
        ] as $key => $color) {
            $coordinates = [];
            foreach ($curve[$key] as $index => $value) {
                $x = $padding + ($count === 1 ? 0 : ($index / ($count - 1)) * ($width - ($padding * 2)));
                $y = $height - $padding - (min(100, max(0, (float) $value)) / 100) * ($height - ($padding * 2));
                $coordinates[] = number_format($x, 2, '.', '').','.number_format($y, 2, '.', '');
            }
            $points[] = '<polyline fill="none" stroke="'.$color.'" stroke-width="3" points="'.implode(' ', $coordinates).'"/>';
        }
        $marker = '';
        if ($curve['currentWeek'] > 0) {
            $currentIndex = min($count - 1, $curve['currentWeek'] - 1);
            $markerX = $padding + ($count === 1 ? 0 : ($currentIndex / ($count - 1)) * ($width - ($padding * 2)));
            $marker = '<line x1="'.number_format($markerX, 2, '.', '').'" y1="'.$padding.'" x2="'.number_format($markerX, 2, '.', '').'" y2="'.($height - $padding).'" stroke="#D99018" stroke-width="2" stroke-dasharray="6 5"/>';
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" width="'.$width.'" height="'.$height.'" viewBox="0 0 '.$width.' '.$height.'"><rect width="100%" height="100%" fill="#fff"/><line x1="'.$padding.'" y1="'.$padding.'" x2="'.$padding.'" y2="'.($height - $padding).'" stroke="#AAB7C7"/><line x1="'.$padding.'" y1="'.($height - $padding).'" x2="'.($width - $padding).'" y2="'.($height - $padding).'" stroke="#AAB7C7"/>'.$marker.implode('', $points).'</svg>';
    }

    private function columnLetter(int $index): string
    {
        return Coordinate::stringFromColumnIndex($index);
    }
}
