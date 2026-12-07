<?php

use App\Models\DokumenProyek;
use App\Models\KategoriDokumen;
use App\Models\ProjectAssignment;
use App\Models\Proyek;
use App\Models\Role;
use App\Models\User;
use App\Models\VersiDokumen;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function planningDocumentUser(string $roleName): User
{
    $role = Role::create(['name' => $roleName]);

    return User::factory()->create([
        'role_id' => $role->getKey(),
        'email_verified_at' => now(),
    ]);
}

it('creates planning documents that are immediately available with a private file version', function (): void {
    Storage::fake('local');
    $staff = planningDocumentUser('Staf Teknis');
    $project = Proyek::factory()->create();
    ProjectAssignment::create([
        'project_id' => $project->getKey(),
        'user_id' => $staff->getKey(),
        'role_in_project' => 'Staf Teknis',
        'assigned_date' => now()->toDateString(),
        'status' => 'active',
    ]);

    $response = $this->actingAs($staff)->post(route('dokumen-proyek.store'), [
        'proyek_id' => $project->getKey(),
        'nama_dokumen' => 'Gambar Denah Lantai 1',
        'deskripsi' => 'Rencana denah untuk pemeriksaan.',
        'files' => [UploadedFile::fake()->createWithContent('denah.pdf', '%PDF-1.4 planning document')],
    ]);

    $document = DokumenProyek::query()->where('proyek_id', $project->getKey())->firstOrFail();
    $version = VersiDokumen::query()->where('dokumen_proyek_id', $document->getKey())->firstOrFail();
    $response->assertRedirect(route('dokumen-proyek.show', $document));
    expect($document->verificationStatus()?->value)->toBe('pending_review')
        ->and($document->nomor_dokumen)->toStartWith('DOC-')
        ->and($version->user_id)->toBe($staff->getKey())
        ->and($version->disk)->toBe('local');
    Storage::disk('local')->assertExists($version->path_file);
    $this->assertDatabaseHas('dokumen_proyek', [
        'id' => $document->getKey(),
        'proyek_id' => $project->getKey(),
        'kategori_dokumen_id' => null,
    ]);

    $this->actingAs($staff)->get(route('versi-dokumen.view', $version))->assertOk();
    $this->actingAs($staff)->get(route('versi-dokumen.download', $version))->assertOk();
    $this->actingAs($staff)
        ->from(route('dokumen-proyek.show', $document))
        ->post(route('dokumen-proyek.versi.store', $document), ['files' => []])
        ->assertSessionHasErrors('files');

    $outsider = planningDocumentUser('Staf Teknis');
    $this->actingAs($outsider)->get(route('versi-dokumen.download', $version))->assertForbidden();
});

it('does not create document metadata when the uploaded file type is invalid', function (): void {
    Storage::fake('local');
    $staff = planningDocumentUser('Staf Teknis');
    $project = Proyek::factory()->create();
    $category = KategoriDokumen::create(['nama_kategori' => 'Siteplan']);
    ProjectAssignment::create([
        'project_id' => $project->getKey(),
        'user_id' => $staff->getKey(),
        'role_in_project' => 'Staf Teknis',
        'assigned_date' => now()->toDateString(),
        'status' => 'active',
    ]);

    $this->actingAs($staff)
        ->from(route('dokumen-proyek.create', ['proyek_id' => $project->getKey()]))
        ->post(route('dokumen-proyek.store'), [
            'proyek_id' => $project->getKey(),
            'kategori_dokumen_id' => $category->getKey(),
            'nama_dokumen' => 'File executable',
            'files' => [UploadedFile::fake()->create('payload.exe', 10, 'application/octet-stream')],
        ])
        ->assertSessionHasErrors('files');

    expect(DokumenProyek::query()->where('proyek_id', $project->getKey())->exists())->toBeFalse();
    expect(VersiDokumen::query()->exists())->toBeFalse();
});

it('stores optional master templates privately and enforces project access for downloads', function (): void {
    Storage::fake('local');
    $administrator = planningDocumentUser('Staff Administrasi');
    $projectStaff = planningDocumentUser('Pengawas Lapangan');
    $project = Proyek::factory()->create();
    $otherProject = Proyek::factory()->create();
    $category = KategoriDokumen::create(['nama_kategori' => 'Masterplan']);
    ProjectAssignment::create([
        'project_id' => $project->getKey(),
        'user_id' => $projectStaff->getKey(),
        'role_in_project' => 'Pengawas Lapangan',
        'assigned_date' => now()->toDateString(),
        'status' => 'active',
    ]);

    $this->actingAs($administrator)
        ->put(route('kategori-dokumen.template.update', $category), [
            'template' => UploadedFile::fake()->createWithContent('template-masterplan.pdf', '%PDF-1.4 masterplan template'),
        ])
        ->assertRedirect();

    $category->refresh();
    expect($category->template_path)->toStartWith('document-templates/'.$category->getKey().'/');
    Storage::disk('local')->assertExists($category->template_path);
    $templatePath = $category->template_path;

    $this->actingAs($projectStaff)
        ->get(route('project-document-template.download', [$project, $category]))
        ->assertOk();
    $this->actingAs($projectStaff)
        ->get(route('project-document-template.view', [$project, $category]))
        ->assertOk();
    $this->actingAs($projectStaff)
        ->get(route('project-document-template.download', [$otherProject, $category]))
        ->assertForbidden();

    $this->actingAs($projectStaff)
        ->put(route('kategori-dokumen.template.update', $category), [
            'template' => UploadedFile::fake()->createWithContent('replacement.pdf', '%PDF-1.4 replacement'),
        ])
        ->assertForbidden();

    $this->actingAs($administrator)
        ->delete(route('kategori-dokumen.template.destroy', $category))
        ->assertRedirect();
    expect($category->fresh()->template_path)->toBeNull();
    Storage::disk('local')->assertMissing($templatePath);
});

it('does not expose documents across projects to unassigned staff', function (): void {
    Storage::fake('local');
    $assigned = planningDocumentUser('Staf Teknis');
    $unassigned = planningDocumentUser('Staf Teknis');
    $project = Proyek::factory()->create();
    $category = KategoriDokumen::create(['nama_kategori' => 'Berita Acara Pembentukan P2SP']);
    ProjectAssignment::create([
        'project_id' => $project->getKey(),
        'user_id' => $assigned->getKey(),
        'role_in_project' => 'Staf Teknis',
        'assigned_date' => now()->toDateString(),
        'status' => 'active',
    ]);
    $document = DokumenProyek::create([
        'proyek_id' => $project->getKey(),
        'kategori_dokumen_id' => $category->getKey(),
        'nama_dokumen' => 'Dokumen terbatas proyek',
    ]);

    $this->actingAs($assigned)->get(route('dokumen-proyek.show', $document))->assertOk();
    $this->actingAs($unassigned)->get(route('dokumen-proyek.show', $document))->assertForbidden();
    $this->actingAs($unassigned)->get(route('dokumen-proyek.index', ['proyek_id' => $project->getKey()]))->assertForbidden();
});
