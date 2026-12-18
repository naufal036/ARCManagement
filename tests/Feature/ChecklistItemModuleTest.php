<?php

use App\Models\ChecklistItem;
use App\Models\ProjectAssignment;
use App\Models\Proyek;
use App\Models\Role;
use App\Models\User;

it('persists checklist CRUD and recalculates completion progress', function (): void {
    $role = Role::create(['name' => 'Staff Administrasi']);
    $user = User::factory()->create(['role_id' => $role->getKey()]);
    $project = Proyek::factory()->create();

    $this->actingAs($user)
        ->post(route('checklist.store', $project), [
            'nama_kegiatan' => 'Pemeriksaan pondasi',
            'catatan' => 'Periksa hasil pekerjaan pondasi.',
            'deadline' => '2026-06-15',
            'status' => 'not_started',
        ])
        ->assertRedirect();
    $item = ChecklistItem::query()->where('proyek_id', $project->getKey())->firstOrFail();
    $this->assertDatabaseHas('checklist_items', [
        'id' => $item->getKey(),
        'user_id' => $user->getKey(),
        'status' => 'not_started',
        'is_completed' => false,
    ]);

    $this->actingAs($user)
        ->post(route('checklist.store', $project), [
            'nama_kegiatan' => 'Pemeriksaan bekisting',
            'status' => 'completed',
        ])
        ->assertRedirect();

    $this->actingAs($user)
        ->get(route('checklist.index', $project))
        ->assertOk()
        ->assertSee('1 / 2 pekerjaan')
        ->assertSee('50.00%');

    $this->actingAs($user)
        ->put(route('checklist.update', [$project, $item]), [
            'nama_kegiatan' => 'Pemeriksaan pondasi revisi',
            'catatan' => 'Hasil pemeriksaan telah diperbarui.',
            'deadline' => '2026-06-20',
            'status' => 'completed',
        ])
        ->assertRedirect();
    $this->assertDatabaseHas('checklist_items', [
        'id' => $item->getKey(),
        'nama_kegiatan' => 'Pemeriksaan pondasi revisi',
        'status' => 'completed',
        'is_completed' => true,
    ]);

    $this->actingAs($user)
        ->get(route('checklist.index', $project))
        ->assertOk()
        ->assertSee('2 / 2 pekerjaan')
        ->assertSee('100.00%');

    $this->actingAs($user)
        ->delete(route('checklist.destroy', [$project, $item]))
        ->assertRedirect();

    $this->assertDatabaseMissing('checklist_items', ['id' => $item->getKey()]);
});

it('hides checklist items that belong to a different project', function (): void {
    $role = Role::create(['name' => 'Admin']);
    $user = User::factory()->create(['role_id' => $role->getKey()]);
    $project = Proyek::factory()->create();
    $otherProject = Proyek::factory()->create();
    $item = ChecklistItem::query()->create([
        'proyek_id' => $otherProject->getKey(),
        'user_id' => $user->getKey(),
        'nama_kegiatan' => 'Checklist proyek lain',
        'status' => 'not_started',
    ]);

    $this->actingAs($user)
        ->put(route('checklist.update', [$project, $item]), ['status' => 'completed'])
        ->assertNotFound();
});

it('allows operational roles without assignments and scopes field supervisors by assignment', function (): void {
    $project = Proyek::factory()->create();
    $roles = ['Admin', 'Direktur', 'Manager', 'Staff Teknis', 'Staf Teknis'];

    foreach ($roles as $roleName) {
        $role = Role::create(['name' => $roleName]);
        $user = User::factory()->create(['role_id' => $role->getKey()]);

        $this->actingAs($user)->get(route('checklist.index', $project))->assertOk();
    }

    $supervisorRole = Role::create(['name' => 'Pengawas Lapangan']);
    $assigned = User::factory()->create(['role_id' => $supervisorRole->getKey()]);
    $unassigned = User::factory()->create(['role_id' => $supervisorRole->getKey()]);
    ProjectAssignment::create([
        'project_id' => $project->getKey(),
        'user_id' => $assigned->getKey(),
        'role_in_project' => 'Pengawas Lapangan',
        'assigned_date' => '2026-01-01',
        'status' => 'active',
    ]);

    $this->actingAs($assigned)->get(route('checklist.index', $project))->assertOk();
    $this->actingAs($unassigned)->get(route('checklist.index', $project))->assertForbidden();
});
