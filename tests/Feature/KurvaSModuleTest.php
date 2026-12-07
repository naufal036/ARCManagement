<?php

use App\Models\KurvaSWeeklyEntry;
use App\Models\Proyek;
use App\Models\Rab;
use App\Models\RabItem;
use App\Models\Role;
use App\Models\User;
use App\Services\KurvaSService;
use PhpOffice\PhpSpreadsheet\IOFactory;

function kurvaSManager(): User
{
    $role = Role::create(['name' => 'Manager']);

    return User::factory()->create(['role_id' => $role->getKey()]);
}

function kurvaSProject(): Proyek
{
    return Proyek::factory()->create([
        'tanggal_mulai' => '2026-01-05',
        'tanggal_selesai' => '2026-01-18',
    ]);
}

function kurvaSWorkItems(Proyek $project): array
{
    $rab = Rab::factory()->create(['proyek_id' => $project->getKey()]);
    $category = RabItem::factory()->create([
        'rab_id' => $rab->getKey(),
        'uraian_pekerjaan' => 'Pekerjaan struktur',
        'nominal_biaya' => 0,
        'is_category' => true,
    ]);
    $first = RabItem::factory()->create([
        'rab_id' => $rab->getKey(),
        'parent_item_id' => $category->getKey(),
        'uraian_pekerjaan' => 'Pekerjaan pondasi',
        'nominal_biaya' => 100,
        'volume' => 10,
        'satuan' => 'm3',
    ]);
    $second = RabItem::factory()->create([
        'rab_id' => $rab->getKey(),
        'parent_item_id' => $category->getKey(),
        'uraian_pekerjaan' => 'Pekerjaan struktur',
        'nominal_biaya' => 300,
        'volume' => 30,
        'satuan' => 'm3',
        'urutan' => 1,
    ]);

    return [$first, $second];
}

it('calculates weighted weekly and cumulative progress from work item entries', function (): void {
    $this->travelTo('2026-01-12 12:00:00');
    $project = kurvaSProject();
    [$first, $second] = kurvaSWorkItems($project);

    foreach ([
        [$first, 1, 20, 10],
        [$second, 1, 50, 30],
        [$first, 2, 30, 20],
        [$second, 2, 40, 30],
    ] as [$item, $week, $planned, $actual]) {
        KurvaSWeeklyEntry::query()->create([
            'proyek_id' => $project->getKey(),
            'rab_item_id' => $item->getKey(),
            'week_number' => $week,
            'planned_percentage' => $planned,
            'actual_percentage' => $actual,
        ]);
    }

    $curve = app(KurvaSService::class)->forProject($project);

    expect($curve['totalWeeks'])->toBe(2)
        ->and($curve['weeks'][0]['planned'])->toBe(42.5)
        ->and($curve['weeks'][0]['actual'])->toBe(25.0)
        ->and($curve['weeks'][1]['planned'])->toBe(37.5)
        ->and($curve['weeks'][1]['actual'])->toBe(27.5)
        ->and($curve['weeks'][1]['actualCumulative'])->toBe(52.5)
        ->and($curve['weeks'][1]['deviation'])->toBe(-27.5)
        ->and($curve['rows'][0]['type'])->toBe('group')
        ->and($curve['rows'][1]['type'])->toBe('category')
        ->and($curve['rows'][1]['totalCost'])->toBe(400.0)
        ->and($curve['rows'][1]['weight'])->toBe(100.0);
});

it('returns zero weights when every work item has zero cost', function (): void {
    $project = kurvaSProject();
    $rab = Rab::factory()->create(['proyek_id' => $project->getKey()]);
    RabItem::factory()->create([
        'rab_id' => $rab->getKey(),
        'nominal_biaya' => 0,
    ]);

    $curve = app(KurvaSService::class)->forProject($project);

    expect($curve['totalCost'])->toBe(0.0)
        ->and($curve['rows'][0]['weight'])->toBe(0.0)
        ->and($curve['weeks'][0]['actual'])->toBe(0.0);
});

it('recalculates later weeks after an earlier weekly entry is edited and rejects duplicate progress', function (): void {
    $this->travelTo('2026-01-12 12:00:00');
    $manager = kurvaSManager();
    $project = kurvaSProject();
    [$first, $second] = kurvaSWorkItems($project);

    foreach ([
        [$first, 1, 20, 10],
        [$second, 1, 50, 30],
        [$first, 2, 10, 80],
        [$second, 2, 40, 30],
    ] as [$item, $week, $planned, $actual]) {
        KurvaSWeeklyEntry::query()->create([
            'proyek_id' => $project->getKey(),
            'rab_item_id' => $item->getKey(),
            'week_number' => $week,
            'planned_percentage' => $planned,
            'actual_percentage' => $actual,
        ]);
    }

    $this->actingAs($manager)
        ->put(route('kurva-s.weeks.store', $project), [
            'week_number' => 1,
            'entries' => [
                $first->getKey() => ['planned_percentage' => 30, 'actual_percentage' => 20, 'note' => 'Revisi minggu pertama'],
            ],
        ])
        ->assertRedirect();

    $curve = app(KurvaSService::class)->forProject($project);
    expect($curve['weeks'][1]['actualCumulative'])->toBe(70.0)
        ->and(KurvaSWeeklyEntry::query()->where('rab_item_id', $first->getKey())->count())->toBe(2);
    $this->assertDatabaseHas('kurva_s_weekly_entries', [
        'rab_item_id' => $first->getKey(),
        'week_number' => 1,
        'user_id' => $manager->getKey(),
        'note' => 'Revisi minggu pertama',
    ]);

    $this->actingAs($manager)
        ->from(route('kurva-s.show', $project))
        ->put(route('kurva-s.weeks.store', $project), [
            'week_number' => 1,
            'entries' => [
                $first->getKey() => ['planned_percentage' => 30, 'actual_percentage' => 20.0001],
            ],
        ])
        ->assertSessionHasErrors("entries.{$first->getKey()}.actual_percentage");

    $this->assertDatabaseHas('kurva_s_weekly_entries', [
        'rab_item_id' => $first->getKey(),
        'week_number' => 1,
        'actual_percentage' => '20.0000',
    ]);
});

it('exports an xlsx with live formulas and a landscape pdf', function (): void {
    $manager = kurvaSManager();
    $project = kurvaSProject();
    [$first] = kurvaSWorkItems($project);
    KurvaSWeeklyEntry::query()->create([
        'proyek_id' => $project->getKey(),
        'rab_item_id' => $first->getKey(),
        'week_number' => 1,
        'planned_percentage' => 25,
        'actual_percentage' => 20,
    ]);

    $xlsxResponse = $this->actingAs($manager)->get(route('kurva-s.export.xlsx', $project))->assertOk();
    $xlsxContent = $xlsxResponse->streamedContent();
    $temporaryPath = tempnam(sys_get_temp_dir(), 'kurva-s-');
    if ($temporaryPath === false) {
        throw new RuntimeException('Unable to allocate a temporary workbook path.');
    }

    try {
        if (file_put_contents($temporaryPath, $xlsxContent) !== strlen($xlsxContent)) {
            throw new RuntimeException('Unable to write the exported workbook for validation.');
        }

        $workbook = IOFactory::createReader('Xlsx')->load($temporaryPath);
        $formulas = [];
        foreach ($workbook->getWorksheetIterator() as $sheet) {
            foreach ($sheet->getCellCollection()->getCoordinates() as $coordinate) {
                $value = $sheet->getCell($coordinate)->getValue();
                if (is_string($value) && str_starts_with($value, '=')) {
                    $formulas[] = $value;
                }
            }
        }
        $workbook->disconnectWorksheets();
    } finally {
        unlink($temporaryPath);
    }

    expect($formulas)->not->toBeEmpty()
        ->and(collect($formulas)->contains(fn (string $formula): bool => str_contains($formula, '#REF!')))->toBeFalse();

    $pdfResponse = $this->actingAs($manager)->get(route('kurva-s.export.pdf', $project))->assertOk();
    expect(str_starts_with($pdfResponse->getContent(), '%PDF-'))->toBeTrue();
});
