<?php

namespace App\Http\Controllers;

use App\Models\DokumenProyek;
use App\Models\VersiDokumen;
use App\Services\DokumenFileService;
use App\Services\DokumenVersionUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VersiDokumenController extends Controller
{
    public function __construct(
        private readonly DokumenFileService $fileService,
        private readonly DokumenVersionUploadService $uploadService,
    ) {}

    public function store(Request $request, DokumenProyek $dokumenProyek): RedirectResponse
    {
        Gate::authorize('uploadVersion', $dokumenProyek);
        $uploadedCount = $this->uploadService->upload($request, $dokumenProyek, $request->file('files', []));

        return redirect()->route('dokumen-proyek.show', $dokumenProyek)
            ->with('success', $uploadedCount.' file berhasil diunggah sebagai versi dokumen.');
    }

    public function view(VersiDokumen $versiDokumen)
    {
        $versiDokumen->loadMissing('dokumenProyek');
        abort_unless($versiDokumen->dokumenProyek !== null, 404);
        Gate::authorize('downloadVersion', $versiDokumen->dokumenProyek);
        abort_unless(in_array($versiDokumen->mime_type, ['application/pdf', 'image/png', 'image/jpeg'], true), 404);

        $this->assertFileIntegrity($versiDokumen);
        $disk = Storage::disk('local');

        return response()->file($disk->path($versiDokumen->path_file), [
            'Content-Type' => $versiDokumen->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline; filename="'.$this->safeFileName($versiDokumen->nama_file_asli).'"',
        ]);
    }

    public function download(VersiDokumen $versiDokumen): StreamedResponse
    {
        $versiDokumen->loadMissing('dokumenProyek');
        abort_unless($versiDokumen->dokumenProyek !== null, 404);
        Gate::authorize('downloadVersion', $versiDokumen->dokumenProyek);
        $this->assertFileIntegrity($versiDokumen);

        return Storage::disk('local')->download($versiDokumen->path_file, $this->safeFileName($versiDokumen->nama_file_asli), [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function safeFileName(string $name): string
    {
        $name = basename(str_replace(["\r", "\n"], '', $name));

        return preg_replace('/[^A-Za-z0-9._ -]/', '_', $name) ?: 'dokumen';
    }

    private function assertFileIntegrity(VersiDokumen $version): void
    {
        $status = $this->fileService->verifyChecksum($version);
        abort_if($status === 404, 404);
        abort_if($status === 409, 409, 'Integritas file dokumen tidak dapat diverifikasi.');
    }
}
