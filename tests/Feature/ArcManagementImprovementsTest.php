<?php

use App\Models\Contract;
use App\Models\JenisPekerjaan;
use App\Models\Klien;
use App\Models\ProgressProyek;
use App\Models\ProjectAssignment;
use App\Models\Proyek;
use App\Models\Role;
use App\Models\SystemConfig;
use App\Models\User;
use App\Models\WeeklyDocumentation;
use App\Models\WeeklyDocumentationRoom;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->adminRole = Role::create(['nama_role' => 'Admin']);
    $this->direkturRole = Role::create(['nama_role' => 'Direktur']);
    $this->staffRole = Role::create(['nama_role' => 'Staf Teknis']);

    $this->admin = User::factory()->create(['role_id' => $this->adminRole->id]);
    $this->direktur = User::factory()->create(['role_id' => $this->direkturRole->id]);
    $this->staff = User::factory()->create(['role_id' => $this->staffRole->id]);

    $this->klien = Klien::create([
        'nama_klien' => 'Dinas Pendidikan',
        'email' => 'dinas@example.test',
        'no_telepon' => '081234567890',
        'alamat' => 'Jl. Pendidikan No. 1',
    ]);

    $this->jenis = JenisPekerjaan::create(['nama_pekerjaan' => 'Rehabilitasi Sekolah']);

    $this->proyek = Proyek::create([
        'kode_proyek' => 'PRJ-2026-001',
        'nama_proyek' => 'Rehabilitasi SD Negeri 01',
        'klien_id' => $this->klien->id,
        'jenis_pekerjaan_id' => $this->jenis->id,
        'lokasi' => 'Kab. Deli Serdang, Sumatera Utara',
        'tanggal_mulai' => '2026-01-05',
        'tanggal_selesai' => '2026-03-01',
        'nilai_kontrak' => 500000000,
        'status' => 'Aktif',
    ]);
});

it('opens the RAB page cleanly with workflow history relations', function (): void {
    $this->actingAs($this->admin)
        ->get(route('project-rab.show', $this->proyek))
        ->assertOk()
        ->assertSee($this->proyek->nama_proyek);
});

it('creates, updates, and deletes internal and external team assignments', function (): void {
    $this->actingAs($this->admin)
        ->post(route('project-assignment.store'), [
            'project_id' => $this->proyek->id,
            'member_type' => 'internal',
            'user_id' => $this->staff->id,
            'role_in_project' => 'Site Engineer',
            'assigned_date' => '2026-01-10',
            'status' => 'active',
        ])
        ->assertRedirect();

    $internal = ProjectAssignment::query()->where('user_id', $this->staff->id)->firstOrFail();
    expect($internal->role_in_project)->toBe('Site Engineer');

    $this->actingAs($this->admin)
        ->post(route('project-assignment.store'), [
            'project_id' => $this->proyek->id,
            'member_type' => 'external',
            'external_name' => 'Budi Santoso',
            'external_phone' => '081299998888',
            'external_expertise' => 'MEP',
            'role_in_project' => 'Konsultan MEP',
            'assigned_date' => '2026-01-12',
            'status' => 'active',
        ])
        ->assertRedirect();

    $external = ProjectAssignment::query()->whereNotNull('external_member_id')->firstOrFail();
    expect($external->externalMember->name)->toBe('Budi Santoso');

    $this->actingAs($this->admin)
        ->put(route('project-assignment.update', $external), [
            'project_id' => $this->proyek->id,
            'member_type' => 'external',
            'external_member_id' => $external->external_member_id,
            'external_name' => 'Budi Santoso Updated',
            'role_in_project' => 'Lead MEP',
            'assigned_date' => '2026-01-12',
            'status' => 'active',
        ])
        ->assertRedirect();

    expect($external->fresh()->role_in_project)->toBe('Lead MEP');
    expect($external->fresh()->externalMember->name)->toBe('Budi Santoso Updated');

    $this->actingAs($this->admin)
        ->delete(route('project-assignment.destroy', $external))
        ->assertRedirect(route('project-assignment.index'));
});

it('keeps Kurva S and weekly progress reports synchronized without auto/manual dropdowns', function (): void {
    $this->actingAs($this->admin)
        ->postJson(route('progress-proyek.weekly.store'), [
            'proyek_id' => $this->proyek->id,
            'week_number' => 1,
            'planned_percentage' => 15.00,
            'weekly_realization' => 10.00,
        ])
        ->assertOk()
        ->assertJsonPath('curve.plannedCumulative.0', 15)
        ->assertJsonPath('curve.actualCumulative.0', 10)
        ->assertJsonPath('curve.weeklyRows.0.weeklyDeviation', -5);

    $report = ProgressProyek::query()->where('proyek_id', $this->proyek->id)->where('week_number', 1)->firstOrFail();

    $this->actingAs($this->admin)
        ->patchJson(route('progress-proyek.weekly.update', $report), [
            'weekly_realization' => 20.00,
        ])
        ->assertOk()
        ->assertJsonPath('curve.actualCumulative.0', 20)
        ->assertJsonPath('curve.weeklyRows.0.weeklyDeviation', 5);

    $this->actingAs($this->admin)
        ->get(route('progress-proyek.index', ['project_id' => $this->proyek->id]))
        ->assertOk()
        ->assertSee('value="15.00"', false)
        ->assertSee('value="20.00"', false)
        ->assertDontSee('Otomatis')
        ->assertDontSee('Manual');
});

it('renders project identity edit fields in the requested order and updated project detail card', function (): void {
    $editHtml = $this->actingAs($this->admin)
        ->get(route('proyek.edit', $this->proyek))
        ->assertOk()
        ->getContent();

    expect(strpos($editHtml, 'name="klien_id"'))->toBeLessThan(strpos($editHtml, 'name="nama_proyek"'));
    expect(strpos($editHtml, 'name="jenis_pekerjaan_id"'))->toBeLessThan(strpos($editHtml, 'name="nama_proyek"'));

    $this->actingAs($this->admin)
        ->get(route('proyek.show', $this->proyek))
        ->assertOk()
        ->assertSee('Tahun Proyek')
        ->assertSee('2026')
        ->assertDontSee('dinas@example.test')
        ->assertSee('Progress Reports')
        ->assertSee('Upload Document +');
});

it('renders the sidebar in the exact requested order and updates app name from system config', function (): void {
    $this->actingAs($this->admin)
        ->post(route('settings.update'), ['app_name' => 'ARC Construction'])
        ->assertRedirect(route('settings.index'));

    expect(SystemConfig::appName())->toBe('ARC Construction');

    $html = $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('ARC Construction')
        ->getContent();

    $orderedLabels = [
        'Beranda',
        'Proyek',
        'Klien',
        'Kontrak',
        'Jenis Pekerjaan',
        'Tim &amp; Penugasan Proyek',
        'Perencanaan',
        'Pengawasan',
        'Laporan Arsip Dokumen',
        'Pengaturan Sistem',
        'Manajemen Pengguna',
        'Profil Pribadi',
    ];

    $previousPos = -1;
    foreach ($orderedLabels as $label) {
        $pos = strpos($html, $label);
        expect($pos)->not->toBeFalse();
        expect($pos)->toBeGreaterThan($previousPos);
        $previousPos = $pos;
    }
});

it('renders project recap with the exact 5 columns', function (): void {
    Contract::create([
        'project_id' => $this->proyek->id,
        'contract_number' => 'KTR-001',
        'contract_name' => 'Kontrak Utama',
        'contract_value' => 750000000,
        'contract_date' => '2026-01-05',
        'start_date' => '2026-01-05',
        'end_date' => '2026-03-01',
    ]);

    $this->actingAs($this->admin)
        ->get(route('project-recap.index'))
        ->assertOk()
        ->assertSee('Nama Proyek')
        ->assertSee('Klien')
        ->assertSee('Nilai Kontrak')
        ->assertSee('Progress Terakhir')
        ->assertSee('Status')
        ->assertSee('Rp 750.000.000')
        ->assertSee('Belum tersedia');
});

it('manages weekly documentation by week, room, and 4 photo slots with max 4 limit', function (): void {
    Storage::fake('private');

    $this->actingAs($this->admin)
        ->post(route('weekly-documentation.store', $this->proyek), ['week_number' => 1])
        ->assertRedirect();

    $weekly = WeeklyDocumentation::query()->where('proyek_id', $this->proyek->id)->firstOrFail();

    $this->actingAs($this->admin)
        ->post(route('weekly-documentation.rooms.store', $weekly), ['name' => 'Ruang Guru'])
        ->assertRedirect();

    $room = WeeklyDocumentationRoom::query()->where('weekly_documentation_id', $weekly->id)->where('name', 'Ruang Guru')->firstOrFail();
    expect($room->photos()->count())->toBe(4);

    $this->actingAs($this->admin)
        ->get(route('weekly-documentation.rooms.show', [$weekly, $room]))
        ->assertOk()
        ->assertSee('Foto 1')
        ->assertSee('Foto 4');

    $slot1 = $room->photos()->orderBy('slot_index')->firstOrFail();
    $this->actingAs($this->admin)
        ->post(route('weekly-documentation.photos.update', $weekly), [
            'photos' => [
                $slot1->id => [
                    'image' => UploadedFile::fake()->image('ruang-guru-1.jpg'),
                    'description' => 'Pemasangan keramik',
                ],
            ],
        ])
        ->assertRedirect();

    expect($slot1->fresh()->path)->not->toBeNull();

    // Room with uploaded photo cannot be deleted
    $this->actingAs($this->admin)
        ->delete(route('weekly-documentation.rooms.destroy', [$weekly, $room]))
        ->assertRedirect();
    expect(WeeklyDocumentationRoom::find($room->id))->not->toBeNull();

    // Fill remaining 3 slots
    $otherSlots = $room->photos()->where('id', '!=', $slot1->id)->get();
    $payload = [];
    foreach ($otherSlots as $idx => $slot) {
        $payload[$slot->id] = [
            'image' => UploadedFile::fake()->image("ruang-guru-{$idx}.jpg"),
            'description' => "Foto {$idx}",
        ];
    }
    $this->actingAs($this->admin)
        ->post(route('weekly-documentation.photos.update', $weekly), ['photos' => $payload])
        ->assertRedirect();

    // 5th photo via store endpoint is rejected
    $this->actingAs($this->admin)
        ->post(route('weekly-documentation.photos.store'), [
            'weekly_documentation_id' => $weekly->id,
            'weekly_documentation_room_id' => $room->id,
            'image' => UploadedFile::fake()->image('fifth.jpg'),
            'description' => 'Foto ke-5',
        ])
        ->assertSessionHasErrors('images');
});
