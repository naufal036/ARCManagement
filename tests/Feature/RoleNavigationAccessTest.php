<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\ManagerRoleSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;

function navigationSidebarMarkup(TestResponse $response): string
{
    $html = $response->getContent();
    $start = strpos($html, '<aside id="app-sidebar"');
    $end = $start === false ? false : strpos($html, '</aside>', $start);

    return $start === false || $end === false ? '' : substr($html, $start, $end - $start);
}

function makeNavigationAccessUser(string $roleName, string $password = 'password'): User
{
    $role = Role::query()->firstOrCreate(['name' => $roleName], ['description' => $roleName]);

    return User::factory()->create([
        'role_id' => $role->getKey(),
        'password' => Hash::make($password),
        'email_verified_at' => now(),
    ]);
}

it('seeds the Manager role idempotently and allows a Manager to authenticate', function (): void {
    app(ManagerRoleSeeder::class)->run();
    app(ManagerRoleSeeder::class)->run();

    $role = Role::query()->where('name', 'Manager')->sole();
    expect(Role::query()->where('name', 'Manager')->count())->toBe(1);

    $manager = User::factory()->create([
        'role_id' => $role->getKey(),
        'password' => Hash::make('manager-secret'),
        'email_verified_at' => now(),
    ]);

    $this->post(route('login'), ['email' => $manager->email, 'password' => 'manager-secret'])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($manager);
});

it('shows the professional navigation to Manager and Staff Teknik but never the user menu', function (): void {
    foreach (['Manager', 'Staf Teknis'] as $roleName) {
        $user = makeNavigationAccessUser($roleName);
        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $sidebar = navigationSidebarMarkup($response);
        expect($sidebar)
            ->toContain('Beranda', 'Perencanaan', 'Rekapitulasi', 'Laporan Pengawasan', 'Klien', 'Profil Pribadi')
            ->not->toContain('Pengaturan Sistem')
            ->not->toContain('Manajemen Pengguna');

        $this->get(route('users.index'))->assertForbidden();
        $this->get(route('settings.index'))->assertForbidden();
        $this->post(route('settings.update'), ['app_name' => 'Tidak Diizinkan'])->assertForbidden();
        $this->get(route('project-recap.index'))->assertOk();
        $this->get(route('klien.index'))->assertOk();
        $this->get(route('contract.index'))->assertOk();
        $this->get(route('project-selection.index', 'rab'))->assertOk();
    }
});

it('gives Admin and Direktur the user menu and permits their user management routes', function (): void {
    foreach (['Admin', 'Direktur'] as $roleName) {
        $user = makeNavigationAccessUser($roleName);

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();
        expect(navigationSidebarMarkup($response))->toContain('Manajemen Pengguna');

        $this->get(route('users.index'))->assertOk();
    }
});

it('limits Pengawas Lapangan navigation and rejects direct URLs to forbidden modules', function (): void {
    $user = makeNavigationAccessUser('Pengawas Lapangan');

    $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();
    expect(navigationSidebarMarkup($response))
        ->toContain('Jadwal Kegiatan', 'Pengawasan', 'Foto Dokumentasi', 'Tim &amp; Penugasan Proyek', 'Profil Pribadi')
        ->not->toContain('Perencanaan', 'Rekapitulasi', 'Klien', 'Jenis Pekerjaan', 'Kontrak', 'Laporan Arsip Dokumen', 'Pengaturan Sistem', 'Manajemen Pengguna');

    foreach ([
        route('project-selection.index', 'rab'),
        route('project-selection.index', 'dokumen'),
        route('klien.index'),
        route('jenis-pekerjaan.index'),
        route('contract.index'),
        route('laporan-arsip-dokumen.index'),
        route('settings.index'),
        route('users.index'),
        route('project-task.index'),
    ] as $forbiddenUrl) {
        $this->get($forbiddenUrl)->assertForbidden();
    }

    $this->get(route('project-selection.index', 'jadwal-kegiatan'))->assertOk();
    $this->get(route('project-selection.index', 'laporan-pengawasan'))->assertOk();
});
