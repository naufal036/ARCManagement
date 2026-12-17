<?php

namespace App\Services;

use App\Enums\DokumenVerificationStatus;
use App\Models\ActivityLog;
use App\Models\DokumenProyek;
use App\Models\DocumentWorkflowSubmission;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class DokumenWorkflowService
{
    public function submitForReview(DokumenProyek $dokumenProyek, int $lockVersion, ?int $recipientId = null): void
    {
        DB::transaction(function () use ($dokumenProyek, $lockVersion, $recipientId): void {
            $document = $this->lockDocument($dokumenProyek);
            Gate::authorize('submitForReview', $document);
            $this->assertCurrentVersion($document, $lockVersion);

            if (! $document->versiDokumen()->exists()) {
                throw ValidationException::withMessages([
                    'workflow' => 'Unggah setidaknya satu file sebelum mengajukan dokumen.',
                ]);
            }

            $beforeStatus = $this->requireStatus($document)->value;
            $document->status_verifikasi = DokumenVerificationStatus::PendingReview;
            $document->verification_cycle++;
            $document->lock_version++;
            $document->save();

            if (Schema::hasTable('document_workflow_submissions') && $recipientId !== null) {
                DocumentWorkflowSubmission::create([
                    'dokumen_proyek_id' => $document->getKey(),
                    'submitted_by' => auth()->id(),
                    'recipient_id' => $recipientId,
                    'version_id' => $document->versiTerbaru()->value('id'),
                    'status' => 'pending',
                    'submitted_at' => now(),
                ]);
            }

            ActivityLog::record(
                'document_submitted_for_review',
                'Dokumen diajukan untuk pemeriksaan Pengawas Lapangan.',
                $document,
                properties: [
                    'project_id' => $document->proyek_id,
                    'category_id' => $document->kategori_dokumen_id,
                    'verification_cycle' => $document->verification_cycle,
                    'before' => ['status_verifikasi' => $beforeStatus],
                    'after' => ['status_verifikasi' => $this->requireStatus($document)->value],
                ]
            );
        });
    }

    public function review(
        DokumenProyek $dokumenProyek,
        int $lockVersion,
        string $decision,
        ?string $note
    ): void {
        DB::transaction(function () use ($dokumenProyek, $lockVersion, $decision, $note): void {
            $document = $this->lockDocument($dokumenProyek);
            Gate::authorize('review', $document);
            $this->assertCurrentVersion($document, $lockVersion);

            $nextStatus = match ($decision) {
                'pass' => DokumenVerificationStatus::PendingReview,
                'approved' => DokumenVerificationStatus::Approved,
                'revision_required' => DokumenVerificationStatus::RevisionRequired,
                'rejected' => DokumenVerificationStatus::Rejected,
            };
            $beforeStatus = $this->requireStatus($document)->value;
            $document->status_verifikasi = $nextStatus;
            $document->lock_version++;
            $document->save();

            if (Schema::hasTable('document_workflow_submissions')) {
                $submission = DocumentWorkflowSubmission::query()->where('dokumen_proyek_id', $document->getKey())->where('recipient_id', auth()->id())->where('status', 'pending')->latest('id')->first();
                if ($submission) {
                    $submission->update(['status' => $decision === 'pass' ? 'awaiting_final' : 'decided', 'decision' => $decision, 'note' => $note, 'decided_at' => $decision === 'pass' ? null : now()]);
                }
            }

            ActivityLog::record(
                'document_review_'.$decision,
                $note ?: 'Pengawas Lapangan menyelesaikan pemeriksaan dokumen.',
                $document,
                properties: [
                    'project_id' => $document->proyek_id,
                    'category_id' => $document->kategori_dokumen_id,
                    'verification_cycle' => $document->verification_cycle,
                    'decision' => $decision,
                    'note' => $note,
                    'before' => ['status_verifikasi' => $beforeStatus],
                    'after' => ['status_verifikasi' => $this->requireStatus($document)->value],
                ]
            );
        });
    }

    public function finalize(
        DokumenProyek $dokumenProyek,
        int $lockVersion,
        string $decision,
        ?string $note
    ): void {
        abort_unless(ActivityLog::hasPropertiesColumn(), 503, 'Schema activity log belum siap untuk workflow verifikasi.');

        DB::transaction(function () use ($dokumenProyek, $lockVersion, $decision, $note): void {
            $document = $this->lockDocument($dokumenProyek);
            Gate::authorize('finalize', $document);
            $this->assertCurrentVersion($document, $lockVersion);

            $reviewPassed = ActivityLog::query()
                ->where('subject_type', class_basename(DokumenProyek::class))
                ->where('subject_id', $document->getKey())
                ->where('activity', 'document_review_pass')
                ->where('properties->verification_cycle', $document->verification_cycle)
                ->exists();

            if (! $reviewPassed) {
                abort(409, 'Pemeriksaan Pengawas Lapangan harus lolos sebelum keputusan Direktur.');
            }

            $nextStatus = match ($decision) {
                'approved' => DokumenVerificationStatus::Approved,
                'revision_required' => DokumenVerificationStatus::RevisionRequired,
                'rejected' => DokumenVerificationStatus::Rejected,
            };
            $beforeStatus = $this->requireStatus($document)->value;
            $document->status_verifikasi = $nextStatus;
            $document->lock_version++;
            $document->save();

            ActivityLog::record(
                'document_final_'.$decision,
                $note ?: 'Direktur memberikan keputusan akhir atas dokumen.',
                $document,
                properties: [
                    'project_id' => $document->proyek_id,
                    'category_id' => $document->kategori_dokumen_id,
                    'verification_cycle' => $document->verification_cycle,
                    'decision' => $decision,
                    'note' => $note,
                    'before' => ['status_verifikasi' => $beforeStatus],
                    'after' => ['status_verifikasi' => $this->requireStatus($document)->value],
                ]
            );
        });
    }

    private function lockDocument(DokumenProyek $dokumenProyek): DokumenProyek
    {
        return DokumenProyek::query()
            ->whereKey($dokumenProyek->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function assertCurrentVersion(DokumenProyek $document, int $lockVersion): void
    {
        if ($document->lock_version !== $lockVersion) {
            abort(409, 'Dokumen telah diubah oleh pengguna lain. Muat ulang halaman sebelum melanjutkan.');
        }
    }

    private function requireStatus(DokumenProyek $document): DokumenVerificationStatus
    {
        $status = $document->verificationStatus();
        abort_unless($status !== null, 409, 'Status verifikasi dokumen tidak valid dan perlu diperbaiki.');

        return $status;
    }
}
