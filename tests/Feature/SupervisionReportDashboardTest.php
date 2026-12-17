<?php

use App\Models\LaporanPengawasan;
use App\Models\ProjectAssignment;
use App\Models\Proyek;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function createSupervisionReportForDashboard(Proyek $project, User $reporter, array $attributes = []): LaporanPengawasan
{
    return LaporanPengawasan::create(array_merge([
        'proyek_id' => $project->getKey(),
        'user_id' => $reporter->getKey(),
        'periode_mulai' => '2026-05-01',
        'periode_selesai' => '2026-05-07',
        'jenis_laporan' => 'Mingguan',
        'nama_pengawas' => $reporter->name,
        'status' => 'Draft',
        'physical_progress' => 25,
        'catatan' => 'Catatan laporan pengawasan.',
        'photo_references' => [],
    ], $attributes));
}

it('opens the reports page with one project selector and no second project choice step', function (): void {
    $adminRole = Role::create(['name' => 'Admin']);
    $admin = User::factory()->create(['role_id' => $adminRole->getKey()]);

    $this->actingAs($admin)
        ->get(route('laporan-pengawasan.index'))
        ->assertOk()
        ->assertSee('Pilih proyek pengawasan')
        ->assertSee('Pilih proyek pengawasan', false)
        ->assertDontSee('Pilih Proyek');
});

it('allows manager globally and assigned technical staff to open supervision reports', function (): void {
    $managerRole = Role::create(['name' => 'Manager']);
    $manager = User::factory()->create(['role_id' => $managerRole->getKey()]);
    $staffRole = Role::create(['name' => 'Staff Teknis']);
    $staff = User::factory()->create(['role_id' => $staffRole->getKey()]);
    $project = Proyek::factory()->create();
    ProjectAssignment::create([
        'project_id' => $project->getKey(),
        'user_id' => $staff->getKey(),
        'role_in_project' => 'Staff Teknis',
        'assigned_date' => '2026-01-01',
        'status' => 'active',
    ]);

    $this->actingAs($manager)
        ->get(route('laporan-pengawasan.index', ['project_id' => $project->getKey()]))
        ->assertOk();

    $unassignedStaffRole = Role::create(['name' => 'Staf Teknis']);
    $unassignedStaff = User::factory()->create(['role_id' => $unassignedStaffRole->getKey()]);
    $this->actingAs($unassignedStaff)
        ->get(route('laporan-pengawasan.index', ['project_id' => $project->getKey()]))
        ->assertOk();

    $this->actingAs($staff)
        ->get(route('project-selection.index', 'laporan-pengawasan'))
        ->assertOk()
        ->assertSee($project->kode_proyek);

    $this->actingAs($staff)
        ->get(route('laporan-pengawasan.index', ['project_id' => $project->getKey()]))
        ->assertOk();
});

it('filters reports and statistics to the selected project and report criteria', function (): void {
    $adminRole = Role::create(['name' => 'Admin']);
    $admin = User::factory()->create(['role_id' => $adminRole->getKey()]);
    $reporter = User::factory()->create(['name' => 'Pengawas Satu']);
    $projectA = Proyek::factory()->create(['nama_proyek' => 'Proyek Dashboard A']);
    $projectB = Proyek::factory()->create(['nama_proyek' => 'Proyek Dashboard B']);

    createSupervisionReportForDashboard($projectA, $reporter, [
        'nama_laporan' => 'Pemeriksaan Struktur',
        'laporan_ke' => 'Mingguan Ke-1',
        'jenis_laporan' => 'Mingguan',
        'status' => 'Draft',
        'periode_mulai' => '2026-05-01',
        'periode_selesai' => '2026-05-07',
        'catatan' => 'Pemeriksaan struktur beton.',
    ]);
    createSupervisionReportForDashboard($projectA, $reporter, [
        'nama_laporan' => 'Pemeriksaan Harian',
        'laporan_ke' => 'Harian Ke-1',
        'jenis_laporan' => 'Harian',
        'status' => 'Disetujui',
        'periode_mulai' => '2026-03-01',
        'periode_selesai' => '2026-03-01',
    ]);
    createSupervisionReportForDashboard($projectB, $reporter, [
        'nama_pengawas' => 'Pengawas Proyek B',
        'catatan' => 'Laporan proyek lain.',
    ]);

    $this->actingAs($admin)
        ->get(route('laporan-pengawasan.index', [
            'project_id' => $projectA->getKey(),
            'nama_laporan' => 'Struktur',
            'laporan_ke' => 'Mingguan Ke-1',
        ]))
        ->assertOk()
        ->assertSee('id="project_id" name="project_id"', false)
        ->assertSee('Pemeriksaan struktur beton.')
        ->assertSee('Pemeriksaan Struktur')
        ->assertSee('Mingguan Ke-1')
        ->assertDontSee('Laporan proyek lain.')
        ->assertDontSee('Pemeriksaan Harian')
        ->assertDontSee('2026-03-01')
        ->assertSee('Total Laporan')
        ->assertSee('>2<', false)
        ->assertSee('1 laporan');
});

it('creates supervision reports directly and retains detail, update, and delete flows', function (): void {
    Storage::fake('private');
    $role = Role::create(['name' => 'Staf Teknis']);
    $user = User::factory()->create(['role_id' => $role->getKey()]);
    $project = Proyek::factory()->create();
    ProjectAssignment::create([
        'project_id' => $project->getKey(),
        'user_id' => $user->getKey(),
        'role_in_project' => 'Staf Teknis',
        'assigned_date' => '2026-01-01',
        'status' => 'active',
    ]);

    $this->actingAs($user)
        ->post(route('laporan-pengawasan.store'), [
            'proyek_id' => $project->getKey(),
            'nama_laporan' => 'Laporan Pengawasan Mingguan',
            'periode_mulai' => '2026-05-01',
            'periode_selesai' => '2026-05-07',
            'jenis_laporan' => 'Mingguan',
            'nama_pengawas' => $user->name,
            'photos' => [UploadedFile::fake()->image('pemeriksaan.jpg')],
        ])
        ->assertRedirect();

    $report = LaporanPengawasan::query()->firstOrFail();
    expect($report->user_id)->toBe($user->getKey());
    $this->assertDatabaseHas('laporan_pengawasans', [
        'id' => $report->getKey(),
        'status' => 'Diajukan',
        'nama_laporan' => 'Laporan Pengawasan Mingguan',
        'laporan_ke' => 'Mingguan Ke-1',
    ]);
    $this->assertDatabaseHas('activity_logs', [
        'subject_type' => 'LaporanPengawasan',
        'subject_id' => $report->getKey(),
        'activity' => 'Create Laporan Pengawasan',
    ]);
    expect($report->photo_references)->toHaveCount(1);
    Storage::disk('private')->assertExists($report->photo_references[0]['path']);

    $this->actingAs($user)
        ->post(route('laporan-pengawasan.store'), [
            'proyek_id' => $project->getKey(),
            'nama_laporan' => 'Laporan Mingguan Kedua',
            'periode_mulai' => '2026-05-08',
            'periode_selesai' => '2026-05-14',
            'jenis_laporan' => 'Mingguan',
        ])
        ->assertRedirect();
    $this->assertDatabaseHas('laporan_pengawasans', [
        'proyek_id' => $project->getKey(),
        'nama_laporan' => 'Laporan Mingguan Kedua',
        'laporan_ke' => 'Mingguan Ke-2',
    ]);

    $this->actingAs($user)
        ->post(route('laporan-pengawasan.store'), [
            'proyek_id' => $project->getKey(),
            'nama_laporan' => 'Laporan Harian Pertama',
            'periode_mulai' => '2026-05-15',
            'periode_selesai' => '2026-05-15',
            'jenis_laporan' => 'Harian',
        ])
        ->assertRedirect();
    $this->assertDatabaseHas('laporan_pengawasans', [
        'proyek_id' => $project->getKey(),
        'nama_laporan' => 'Laporan Harian Pertama',
        'laporan_ke' => 'Harian Ke-1',
    ]);

    $this->actingAs($user)
        ->get(route('laporan-pengawasan.show', $report))
        ->assertOk();

    $this->actingAs($user)
        ->put(route('laporan-pengawasan.update', $report), [
            'nama_laporan' => 'Laporan Pengawasan Mingguan Revisi',
            'periode_mulai' => '2026-05-01',
            'periode_selesai' => '2026-05-07',
            'jenis_laporan' => 'Mingguan',
            'status' => 'Diajukan',
        ])
        ->assertRedirect(route('laporan-pengawasan.show', $report));

    $this->assertDatabaseHas('laporan_pengawasans', ['id' => $report->getKey(), 'status' => 'Diajukan']);
    $this->assertDatabaseHas('activity_logs', [
        'subject_type' => 'LaporanPengawasan',
        'subject_id' => $report->getKey(),
        'activity' => 'Update Laporan Pengawasan',
    ]);

    $this->actingAs($user)
        ->delete(route('laporan-pengawasan.destroy', $report))
        ->assertRedirect(route('laporan-pengawasan.index', ['project_id' => $project->getKey()]));

    $this->assertDatabaseMissing('laporan_pengawasans', ['id' => $report->getKey()]);
});

it('rejects a project outside the field supervisor assignment scope', function (): void {
    $role = Role::create(['name' => 'Pengawas Lapangan']);
    $user = User::factory()->create(['role_id' => $role->getKey()]);
    $assignedProject = Proyek::factory()->create();
    $otherProject = Proyek::factory()->create();
    ProjectAssignment::create([
        'project_id' => $assignedProject->getKey(),
        'user_id' => $user->getKey(),
        'role_in_project' => 'Pengawas Lapangan',
        'assigned_date' => '2026-01-01',
        'status' => 'active',
    ]);

    $this->actingAs($user)
        ->get(route('laporan-pengawasan.index', ['project_id' => $otherProject->getKey()]))
        ->assertForbidden();
});
