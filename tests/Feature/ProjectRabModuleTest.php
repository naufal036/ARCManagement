<?php

use App\Models\ProjectAssignment;
use App\Models\Proyek;
use App\Models\Rab;
use App\Models\RabItem;
use App\Models\Role;
use App\Models\User;

function rabModuleUser(string $roleName): User
{
    $role = Role::create(['name' => $roleName]);

    return User::factory()->create([
        'role_id' => $role->getKey(),
        'email_verified_at' => now(),
    ]);
}

it('stores project budget rows and status transitions in the database', function (): void {
    $manager = rabModuleUser('Manager');
    $project = Proyek::factory()->create();

    $this->actingAs($manager)
        ->put(route('project-rab.update', $project), [
            'items' => [
                'first' => ['menu_key' => 'menu_1', 'uraian_pekerjaan' => 'Pekerjaan persiapan', 'nominal_biaya' => '1250000.50', 'urutan' => 0],
                'second' => ['menu_key' => 'menu_2', 'uraian_pekerjaan' => 'Pekerjaan struktur', 'nominal_biaya' => '2750000.25', 'urutan' => 0],
            ],
        ])
        ->assertRedirect();

    $rab = Rab::query()->where('proyek_id', $project->getKey())->firstOrFail();
    expect((float) $rab->items()->sum('nominal_biaya'))->toBe(4000000.75);
    $this->assertDatabaseHas('rab_items', ['rab_id' => $rab->getKey(), 'uraian_pekerjaan' => 'Pekerjaan struktur', 'nominal_biaya' => '2750000.25']);

    $this->actingAs($manager)->post(route('project-rab.submit', $project))->assertRedirect();
    $this->assertDatabaseHas('rabs', ['id' => $rab->getKey(), 'status_pengajuan' => 'submitted', 'status_validasi' => 'pending', 'submitted_by' => $manager->getKey()]);

    $director = rabModuleUser('Direktur');
    $this->actingAs($director)->post(route('project-rab.validation', $project), [
        'status_validasi' => 'approved',
        'catatan_validasi' => null,
    ])->assertRedirect();
    $this->assertDatabaseHas('rabs', ['id' => $rab->getKey(), 'status_validasi' => 'approved', 'validated_by' => $director->getKey()]);
});

it('allows an authorized director to edit an already approved RAB without resetting its workflow', function (): void {
    $manager = rabModuleUser('Manager');
    $director = rabModuleUser('Direktur');
    $project = Proyek::factory()->create();

    $this->actingAs($manager)
        ->put(route('project-rab.update', $project), [
            'items' => [
                'first' => ['menu_key' => 'menu_1', 'uraian_pekerjaan' => 'Pekerjaan awal', 'nominal_biaya' => '1000', 'urutan' => 0],
            ],
        ])
        ->assertRedirect();

    $rab = Rab::query()->where('proyek_id', $project->getKey())->firstOrFail();
    $item = $rab->items()->firstOrFail();
    $this->actingAs($manager)->post(route('project-rab.submit', $project))->assertRedirect();
    $this->actingAs($director)->post(route('project-rab.validation', $project), ['status_validasi' => 'approved'])->assertRedirect();

    $this->actingAs($director)
        ->put(route('project-rab.update', $project), [
            'items' => [
                'first' => ['id' => $item->getKey(), 'menu_key' => 'menu_1', 'uraian_pekerjaan' => 'Pekerjaan diperbarui', 'nominal_biaya' => '2500', 'urutan' => 0],
            ],
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('rab_items', ['id' => $item->getKey(), 'uraian_pekerjaan' => 'Pekerjaan diperbarui', 'nominal_biaya' => '2500.00']);
    $this->assertDatabaseHas('rabs', ['id' => $rab->getKey(), 'status_pengajuan' => 'submitted', 'status_validasi' => 'approved']);
});

it('rejects invalid amounts and rows from another project', function (): void {
    $manager = rabModuleUser('Manager');
    $project = Proyek::factory()->create();
    $otherProject = Proyek::factory()->create();
    $otherRab = Rab::factory()->create(['proyek_id' => $otherProject->getKey()]);
    $foreignItem = RabItem::factory()->create(['rab_id' => $otherRab->getKey()]);

    $this->actingAs($manager)
        ->put(route('project-rab.update', $project), [
            'items' => [
                'foreign' => ['id' => $foreignItem->getKey(), 'menu_key' => 'menu_1', 'uraian_pekerjaan' => 'Manipulasi proyek', 'nominal_biaya' => '100', 'urutan' => 0],
            ],
        ])
        ->assertNotFound();

    $this->actingAs($manager)
        ->put(route('project-rab.update', $project), [
            'items' => [
                'negative' => ['menu_key' => 'menu_1', 'uraian_pekerjaan' => 'Nilai tidak valid', 'nominal_biaya' => '-1', 'urutan' => 0],
            ],
        ])
        ->assertSessionHasErrors('items.negative.nominal_biaya');

    expect(Rab::query()->where('proyek_id', $project->getKey())->exists())->toBeFalse();
});

it('limits project RAB editing to authorized project members and validators', function (): void {
    $assignedStaff = rabModuleUser('Staf Teknis');
    $supervisor = rabModuleUser('Pengawas Lapangan');
    $project = Proyek::factory()->create();
    $otherProject = Proyek::factory()->create();
    ProjectAssignment::create([
        'project_id' => $project->getKey(),
        'user_id' => $assignedStaff->getKey(),
        'role_in_project' => 'Staf Teknis',
        'assigned_date' => now()->toDateString(),
        'status' => 'active',
    ]);
    ProjectAssignment::create([
        'project_id' => $project->getKey(),
        'user_id' => $supervisor->getKey(),
        'role_in_project' => 'Pengawas Lapangan',
        'assigned_date' => now()->toDateString(),
        'status' => 'active',
    ]);

    $this->actingAs($assignedStaff)->get(route('project-rab.show', $project))->assertOk();
    $this->actingAs($supervisor)->get(route('project-rab.show', $project))->assertForbidden();
    $this->actingAs($supervisor)->put(route('project-rab.update', $project), ['items' => []])->assertForbidden();
});
