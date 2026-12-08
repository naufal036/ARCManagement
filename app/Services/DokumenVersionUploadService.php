<?php

namespace App\Services;

use App\Enums\DokumenVerificationStatus;
use App\Models\ActivityLog;
use App\Models\DokumenProyek;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class DokumenVersionUploadService
{
    private const MAX_BATCH_BYTES = 262144000;

    private const ALLOWED_EXTENSIONS = [
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'dwg', 'dxf', 'dgn', 'cad',
        'skp', 'ifc', 'jpg', 'jpeg', 'png', 'webp', 'zip', 'rar',
    ];

    private const MIME_TYPES = [
        'pdf' => ['application/pdf'],
        'dwg' => ['application/acad', 'application/octet-stream', 'application/x-dwg', 'image/vnd.dwg'],
        'dxf' => ['application/dxf', 'application/octet-stream', 'image/vnd.dxf', 'text/plain'],
        'dgn' => ['application/octet-stream', 'application/vnd.dgn', 'application/x-dgn', 'image/vnd.dgn'],
        'cad' => ['application/acad', 'application/octet-stream', 'application/vnd.cad', 'application/x-cad'],
        'doc' => ['application/msword', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'xls' => ['application/vnd.ms-excel', 'application/octet-stream'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
        'png' => ['image/png'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'webp' => ['image/webp'],
        'zip' => ['application/zip', 'application/x-zip-compressed'],
        'rar' => ['application/vnd.rar', 'application/x-rar-compressed', 'application/octet-stream'],
        'skp' => ['application/octet-stream', 'application/vnd.sketchup.skp'],
        'ifc' => ['application/ifc', 'application/octet-stream', 'text/plain'],
    ];

    private const MAGIC_PREFIXES = [
        'pdf' => ['%PDF-'],
        'png' => ["\x89PNG\r\n\x1a\n"],
        'jpg' => ["\xFF\xD8\xFF"],
        'jpeg' => ["\xFF\xD8\xFF"],
        'webp' => ['RIFF'],
        'zip' => ['PK'],
        'docx' => ['PK'],
        'xlsx' => ['PK'],
        'rar' => ['Rar!'],
    ];

    public function __construct(private readonly DokumenFileService $fileService) {}

    /** @param array<int, UploadedFile> $files */
    public function upload(Request $request, DokumenProyek $dokumenProyek, array $files): int
    {
        Gate::authorize('uploadVersion', $dokumenProyek);
        $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:20'],
            'files.*' => ['required', 'file', 'max:256000'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        $totalBytes = array_sum(array_map(fn (UploadedFile $file): int => (int) $file->getSize(), $files));
        if ($totalBytes > self::MAX_BATCH_BYTES) {
            throw ValidationException::withMessages(['files' => 'Ukuran total batch tidak boleh melebihi 250 MB.']);
        }

        $storedPaths = [];
        $completed = false;

        for ($attempt = 1; $attempt <= 3 && ! $completed; $attempt++) {
            $storedPaths = [];

            try {
                DB::transaction(function () use ($files, $request, $dokumenProyek, &$storedPaths): void {
                    $lockedDocument = DokumenProyek::query()
                        ->whereKey($dokumenProyek->getKey())
                        ->lockForUpdate()
                        ->firstOrFail();
                    Gate::authorize('uploadVersion', $lockedDocument);
                    $nextVersion = ((int) $lockedDocument->versiDokumen()->max('nomor_versi')) + 1;
                    $previousStatus = $lockedDocument->verificationStatus()?->value;
                    $lockedDocument->status_verifikasi = DokumenVerificationStatus::PendingReview;
                    $lockedDocument->verification_cycle++;
                    $lockedDocument->lock_version++;
                    $lockedDocument->save();

                    foreach ($files as $file) {
                        $metadata = $this->validateDocumentFile($file);
                        $storageName = Str::uuid().'.'.$metadata['extension'];
                        $path = $file->storeAs('dokumen-proyek/'.$lockedDocument->getKey(), $storageName, 'local');
                        if ($path === false) {
                            throw new \RuntimeException('File dokumen gagal disimpan.');
                        }
                        $storedPaths[] = $path;

                        $version = $lockedDocument->versiDokumen()->create([
                            'nomor_versi' => $nextVersion++,
                            'nama_file' => Str::substr(basename($file->getClientOriginalName()), 0, 255),
                            'nama_file_asli' => Str::substr(basename($file->getClientOriginalName()), 0, 255),
                            'nama_file_storage' => $storageName,
                            'path_file' => $path,
                            'disk' => 'local',
                            'mime_type' => $metadata['mime_type'],
                            'ekstensi' => $metadata['extension'],
                            'ukuran_file' => $metadata['size'],
                            'checksum_sha256' => $metadata['checksum'],
                            'catatan' => $request->input('catatan'),
                            'user_id' => $request->user()->getKey(),
                        ]);

                        ActivityLog::record(
                            'document_version_uploaded',
                            'Versi dokumen baru diunggah.',
                            $lockedDocument,
                            properties: [
                                'project_id' => $lockedDocument->proyek_id,
                                'category_id' => $lockedDocument->kategori_dokumen_id,
                                'version_id' => $version->getKey(),
                                'version_number' => $version->nomor_versi,
                                'file_name' => $version->nama_file_asli,
                                'checksum_sha256' => $version->checksum_sha256,
                                'verification_cycle' => $lockedDocument->verification_cycle,
                                'before' => ['status_verifikasi' => $previousStatus],
                                'after' => ['status_verifikasi' => $lockedDocument->verificationStatus()?->value],
                            ]
                        );
                    }
                });

                $completed = true;
            } catch (QueryException $exception) {
                $this->fileService->cleanup('local', $storedPaths);
                if (! $this->isDuplicateVersionException($exception) || $attempt === 3) {
                    throw $exception;
                }
                usleep(20_000 * $attempt);
            } catch (Throwable $exception) {
                $this->fileService->cleanup('local', $storedPaths);
                throw $exception;
            }
        }

        return count($files);
    }

    /** @return array{extension: string, mime_type: string, size: int, checksum: string} */
    private function validateDocumentFile(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $mimeType = $file->getMimeType() ?: 'application/octet-stream';
        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw ValidationException::withMessages(['files' => 'Format file tidak didukung.']);
        }
        if (! in_array($mimeType, self::MIME_TYPES[$extension], true)) {
            throw ValidationException::withMessages(['files' => 'MIME type tidak sesuai dengan ekstensi file.']);
        }

        $prefix = file_get_contents($file->getRealPath(), false, null, 0, 16) ?: '';
        if (str_starts_with($prefix, 'MZ') || str_starts_with($prefix, "\x7FELF") || str_starts_with($prefix, '#!')) {
            throw ValidationException::withMessages(['files' => 'File executable tidak diizinkan.']);
        }

        $magicValid = false;
        foreach (self::MAGIC_PREFIXES[$extension] ?? [] as $magicPrefix) {
            if (str_starts_with($prefix, $magicPrefix)) {
                $magicValid = true;
                break;
            }
        }
        if (isset(self::MAGIC_PREFIXES[$extension]) && ! $magicValid) {
            throw ValidationException::withMessages(['files' => 'Signature file tidak sesuai dengan ekstensi file.']);
        }
        if ($extension === 'webp' && substr($prefix, 8, 4) !== 'WEBP') {
            throw ValidationException::withMessages(['files' => 'Signature file tidak sesuai dengan ekstensi file.']);
        }

        return [
            'extension' => $extension,
            'mime_type' => $mimeType,
            'size' => (int) $file->getSize(),
            'checksum' => hash_file('sha256', $file->getRealPath()),
        ];
    }

    private function isDuplicateVersionException(QueryException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return str_contains($message, 'nomor_versi')
            || str_contains($message, 'dokumen_proyek_id_nomor_versi_unique');
    }
}
