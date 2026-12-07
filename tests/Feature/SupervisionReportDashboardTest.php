<?php

use App\Models\LaporanPengawasan;
use App\Models\ProjectAssignment;
use App\Models\Proyek;
use App\Models\Role;
use App\Models\User;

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

it('filters reports and statistics to the selected project and report criteria', function (): void {
    $adminRole = Role::create(['name' => 'Admin']);
    $admin = User::factory()->create(['role_id' => $adminRole->getKey()]);
    $reporter = User::factory()->create(['name' => 'Pengawas Satu']);
    $projectA = Proyek::factory()->create(['nama_proyek' => 'Proyek Dashboard A']);
    $projectB = Proyek::factory()->create(['nama_proyek' => 'Proyek Dashboard B']);

    createSupervisionReportForDashboard($projectA, $reporter, [
        'jenis_laporan' => 'Mingguan',
        'status' => 'Draft',
        'periode_mulai' => '2026-05-01',
        'periode_selesai' => '2026-05-07',
        'catatan' => 'Pemeriksaan struktur beton.',
    ]);
    createSupervisionReportForDashboard($projectA, $reporter, [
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
            'jenis_laporan' => 'Mingguan',
            'status' => 'Draft',
            'search' => 'Pengawas Satu',
            'period_from' => '2026-05-01',
            'period_to' => '2026-05-31',
        ]))
        ->assertOk()
        ->assertSee('id="project_id" name="project_id"', false)
        ->assertSee('Pemeriksaan struktur beton.')
        ->assertDontSee('Laporan proyek lain.')
        ->assertDontSee('2026-03-01')
        ->assertSee('Total Laporan')
        ->assertSee('>2<', false)
        ->assertSee('Diajukan / Disetujui');
});

it('keeps supervision report draft, submission, detail, update, and delete flows working', function (): void {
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
            'periode_mulai' => '2026-05-01',
            'periode_selesai' => '2026-05-07',
            'jenis_laporan' => 'Mingguan',
            'nama_pengawas' => $user->name,
            'status' => 'Draft',
        ])
        ->assertRedirect();

    $report = LaporanPengawasan::query()->firstOrFail();
    expect($report->user_id)->toBe($user->getKey());
    $this->assertDatabaseHas('laporan_pengawasans', ['id' => $report->getKey(), 'status' => 'Draft']);

    $this->actingAs($user)
        ->get(route('laporan-pengawasan.show', $report))
        ->assertOk();

    $this->actingAs($user)
        ->put(route('laporan-pengawasan.update', $report), [
            'periode_mulai' => '2026-05-01',
            'periode_selesai' => '2026-05-07',
            'jenis_laporan' => 'Mingguan',
            'status' => 'Diajukan',
        ])
        ->assertRedirect(route('laporan-pengawasan.show', $report));

    $this->assertDatabaseHas('laporan_pengawasans', ['id' => $report->getKey(), 'status' => 'Diajukan']);

    $this->actingAs($user)
        ->delete(route('laporan-pengawasan.destroy', $report))
        ->assertRedirect(route('laporan-pengawasan.index', ['project_id' => $project->getKey()]));

    $this->assertDatabaseMissing('laporan_pengawasans', ['id' => $report->getKey()]);
});

it('rejects a project outside the authenticated user assignment scope', function (): void {
    $role = Role::create(['name' => 'Staf Teknis']);
    $user = User::factory()->create(['role_id' => $role->getKey()]);
    $assignedProject = Proyek::factory()->create();
    $otherProject = Proyek::factory()->create();
    ProjectAssignment::create([
        'project_id' => $assignedProject->getKey(),
        'user_id' => $user->getKey(),
        'role_in_project' => 'Staf Teknis',
        'assigned_date' => '2026-01-01',
        'status' => 'active',
    ]);

    $this->actingAs($user)
        ->get(route('laporan-pengawasan.index', ['project_id' => $otherProject->getKey()]))
        ->assertForbidden();
});
