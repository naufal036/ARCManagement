<?php

use App\Models\ProjectAssignment;
use App\Models\Proyek;
use App\Models\Role;
use App\Models\User;
use App\Models\UserReport;
use App\Models\WeeklyDocumentation;
use App\Models\WeeklyDocumentationPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('renders project statistics from the project type column', function (): void {
    $adminRole = Role::create(['name' => 'Admin']);
    $admin = User::factory()->create(['role_id' => $adminRole->getKey()]);
    Proyek::factory()->create(['project_type' => 'Perencanaan']);
    Proyek::factory()->create(['project_type' => 'Pengawasan']);

    $response = $this->actingAs($admin)->get(route('proyek.index'));

    $response->assertOk()->assertSee('Total Proyek')->assertSee('Perencanaan')->assertSee('Pengawasan');
});

it('allows an administrator to create a user with phone and status fields', function (): void {
    $adminRole = Role::create(['name' => 'Admin']);
    $admin = User::factory()->create(['role_id' => $adminRole->getKey()]);
    $staffRole = Role::create(['name' => 'Staf Teknis']);

    $this->actingAs($admin)
        ->post(route('users.store'), [
            'name' => 'Pengguna Baru',
            'email' => 'pengguna-baru@example.com',
            'phone' => '081234567890',
            'password' => 'password123',
            'role_id' => $staffRole->getKey(),
            'status' => 'active',
        ])
        ->assertRedirect(route('users.index'));

    $this->assertDatabaseHas('users', [
        'email' => 'pengguna-baru@example.com',
        'phone' => '081234567890',
        'status' => 'active',
        'role_id' => $staffRole->getKey(),
    ]);
});

it('reads and updates the canonical system configuration fields', function (): void {
    $adminRole = Role::create(['name' => 'Admin']);
    $admin = User::factory()->create(['role_id' => $adminRole->getKey()]);

    $this->actingAs($admin)->get(route('settings.index'))->assertOk();

    $this->actingAs($admin)
        ->post(route('settings.update'), ['app_name' => 'ARC Management Updated'])
        ->assertRedirect(route('settings.index'));

    $this->assertDatabaseHas('system_configs', [
        'config_key' => 'app_name',
        'config_value' => 'ARC Management Updated',
        'updated_by' => $admin->getKey(),
    ]);
});

it('renders inspection reports for a project classified as supervision', function (): void {
    $adminRole = Role::create(['name' => 'Admin']);
    $admin = User::factory()->create(['role_id' => $adminRole->getKey()]);
    $project = Proyek::factory()->create(['project_type' => 'Pengawasan']);

    $this->actingAs($admin)
        ->get(route('laporan-pengawasan.index', ['project_id' => $project->getKey()]))
        ->assertOk();
});

it('keeps reports owned by the authenticated user and allows report CRUD', function (): void {
    $role = Role::create(['nama_role' => 'Staf Teknis']);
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
        ->get(route('reports.index'))
        ->assertOk();

    $this->actingAs($user)
        ->post(route('reports.store'), [
            'title' => 'Laporan mingguan',
            'proyek_id' => $project->getKey(),
            'status' => 'In Progress',
            'priority' => 'Prioritas II',
            'due_date' => '2026-12-10',
            'notes' => 'Catatan pekerjaan.',
        ])
        ->assertRedirect();

    $report = UserReport::query()->firstOrFail();

    $this->assertDatabaseHas('user_reports', [
        'id' => $report->getKey(),
        'user_id' => $user->getKey(),
        'proyek_id' => $project->getKey(),
    ]);

    $this->actingAs($user)
        ->put(route('reports.update', $report), [
            'title' => 'Laporan diperbarui',
            'proyek_id' => $project->getKey(),
            'status' => 'Completed',
            'priority' => 'Prioritas II',
            'due_date' => '2026-12-10',
            'notes' => 'Selesai.',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('user_reports', ['id' => $report->getKey(), 'status' => 'Completed', 'is_completed' => true]);

    $this->actingAs($user)->delete(route('reports.destroy', $report))->assertRedirect();
    $this->assertDatabaseMissing('user_reports', ['id' => $report->getKey()]);
});

it('isolates weekly documentation to assigned projects and cleans up additional photos', function (): void {
    Storage::fake('private');
    $user = User::factory()->create();
    $project = Proyek::factory()->create();
    $otherProject = Proyek::factory()->create();

    ProjectAssignment::create([
        'project_id' => $project->getKey(),
        'user_id' => $user->getKey(),
        'role_in_project' => 'Staf Teknis',
        'assigned_date' => '2026-01-01',
        'status' => 'active',
    ]);

    $this->actingAs($user)
        ->get(route('weekly-documentation.index', ['project_id' => $otherProject->getKey()]))
        ->assertOk()
        ->assertDontSee($otherProject->nama_proyek);

    $this->actingAs($user)
        ->post(route('weekly-documentation.store', $project), ['week_number' => 1])
        ->assertRedirect();

    $weekly = WeeklyDocumentation::query()->firstOrFail();

    $this->actingAs($user)
        ->post(route('weekly-documentation.rooms.store', $weekly), ['name' => 'Ruang Utama'])
        ->assertRedirect();

    expect($weekly->photos()->where('is_mandatory', true)->count())->toBe(4);

    $this->actingAs($user)
        ->post(route('weekly-documentation.photos.store'), [
            'weekly_documentation_id' => $weekly->getKey(),
            'image' => UploadedFile::fake()->image('tambahan.jpg'),
            'description' => 'Foto tambahan.',
        ])
        ->assertRedirect(route('weekly-documentation.show', $weekly));

    $photo = WeeklyDocumentationPhoto::query()->where('is_mandatory', false)->firstOrFail();
    Storage::disk('private')->assertExists($photo->path);

    $this->actingAs($user)
        ->get(route('weekly-documentation.photos.view', $photo))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('weekly-documentation.photos.download', $photo))
        ->assertOk();

    $this->actingAs($user)
        ->delete(route('weekly-documentation.photos.destroy', $photo))
        ->assertRedirect(route('weekly-documentation.show', $weekly));

    Storage::disk('private')->assertMissing($photo->path);
    $this->assertDatabaseMissing('weekly_documentation_photos', ['id' => $photo->getKey()]);
});
