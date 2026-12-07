<?php

use App\Models\ProjectAssignment;
use App\Models\Proyek;
use App\Models\Role;
use App\Models\User;

it('shows only assignments for the project opened from its team tab', function (): void {
    $role = Role::create(['nama_role' => 'Staff Administrasi']);
    $user = User::factory()->create(['role_id' => $role->id]);
    $projectA = Proyek::factory()->create(['nama_proyek' => 'Proyek A - Tim']);
    $projectB = Proyek::factory()->create(['nama_proyek' => 'Proyek B - Tim']);
    $memberA = User::factory()->create(['name' => 'Anggota Proyek A']);
    $memberB = User::factory()->create(['name' => 'Anggota Proyek B']);

    ProjectAssignment::create([
        'project_id' => $projectA->id,
        'user_id' => $memberA->id,
        'role_in_project' => 'Pengawas A',
        'assigned_date' => '2026-01-01',
        'status' => 'active',
    ]);
    ProjectAssignment::create([
        'project_id' => $projectB->id,
        'user_id' => $memberB->id,
        'role_in_project' => 'Pengawas B',
        'assigned_date' => '2026-01-01',
        'status' => 'active',
    ]);

    $this->actingAs($user)
        ->get(route('project-assignment.index', ['project_id' => $projectA->id]))
        ->assertOk()
        ->assertSee('Anggota Proyek A')
        ->assertDontSee('Anggota Proyek B')
        ->assertSee('name="project_id" value="'.$projectA->id.'"', false);
});

it('keeps global assignment management available to authorized roles', function (): void {
    $role = Role::create(['nama_role' => 'Staff Administrasi']);
    $user = User::factory()->create(['role_id' => $role->id]);
    $projectA = Proyek::factory()->create();
    $projectB = Proyek::factory()->create();
    $memberA = User::factory()->create(['name' => 'Anggota Global A']);
    $memberB = User::factory()->create(['name' => 'Anggota Global B']);

    ProjectAssignment::create([
        'project_id' => $projectA->id,
        'user_id' => $memberA->id,
        'role_in_project' => 'Staff Teknik',
        'assigned_date' => '2026-01-01',
        'status' => 'active',
    ]);
    ProjectAssignment::create([
        'project_id' => $projectB->id,
        'user_id' => $memberB->id,
        'role_in_project' => 'Drafter',
        'assigned_date' => '2026-01-01',
        'status' => 'active',
    ]);

    $this->actingAs($user)
        ->get(route('project-assignment.index'))
        ->assertOk()
        ->assertSee('Anggota Global A')
        ->assertSee('Anggota Global B');
});

it('denies assignment detail access to users without a recognized role', function (): void {
    $user = User::factory()->create();
    $project = Proyek::factory()->create();
    $member = User::factory()->create();
    $assignment = ProjectAssignment::create([
        'project_id' => $project->id,
        'user_id' => $member->id,
        'role_in_project' => 'Drafter',
        'assigned_date' => '2026-01-01',
        'status' => 'active',
    ]);

    $this->actingAs($user)
        ->get(route('project-assignment.show', $assignment))
        ->assertForbidden();
});
