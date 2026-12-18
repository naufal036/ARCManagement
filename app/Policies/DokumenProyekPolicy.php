<?php

namespace App\Policies;

use App\Enums\DokumenVerificationStatus;
use App\Models\ActivityLog;
use App\Models\DocumentWorkflowSubmission;
use App\Models\DokumenProyek;
use App\Models\Proyek;
use App\Models\User;
use App\Support\ProjectAccess;
use Illuminate\Support\Facades\Schema;

class DokumenProyekPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if (in_array($ability, ['submitForReview', 'review', 'finalize'], true)) {
            return $user->role?->name === 'Admin' ? true : null;
        }

        return in_array($user->role?->name, ['Admin', 'Direktur'], true) ? true : null;
    }

    public function view(User $user, DokumenProyek $dokumenProyek): bool
    {
        return $this->hasProjectAccess($user, $dokumenProyek->proyek_id);
    }

    public function create(User $user, Proyek $proyek): bool
    {
        return $this->hasProjectAccess($user, $proyek->getKey());
    }

    public function update(User $user, DokumenProyek $dokumenProyek): bool
    {
        return $this->hasProjectAccess($user, $dokumenProyek->proyek_id);
    }

    public function delete(User $user, DokumenProyek $dokumenProyek): bool
    {
        return $user->role?->name === 'Staff Administrasi'
            && $this->hasProjectAccess($user, $dokumenProyek->proyek_id);
    }

    public function uploadVersion(User $user, DokumenProyek $dokumenProyek): bool
    {
        return $this->hasProjectAccess($user, $dokumenProyek->proyek_id);
    }

    public function downloadVersion(User $user, DokumenProyek $dokumenProyek): bool
    {
        return $this->hasProjectAccess($user, $dokumenProyek->proyek_id);
    }

    public function submitForReview(User $user, DokumenProyek $dokumenProyek): bool
    {
        return in_array($user->role?->name, ['Staff Administrasi', 'Staf Teknis', 'Staff Teknik', 'Manager', 'Pengawas Lapangan'], true)
            && $this->hasProjectAccess($user, $dokumenProyek->proyek_id)
            && in_array($dokumenProyek->status_verifikasi, [
                DokumenVerificationStatus::Draft,
                DokumenVerificationStatus::Rejected,
                DokumenVerificationStatus::RevisionRequired,
            ], true);
    }

    public function review(User $user, DokumenProyek $dokumenProyek): bool
    {
        $isReviewer = (Schema::hasTable('document_workflow_submissions') && DocumentWorkflowSubmission::query()->where('dokumen_proyek_id', $dokumenProyek->getKey())->where('recipient_id', $user->getKey())->where('status', 'pending')->exists())
            || $user->role?->name === 'Direktur'
            || ($user->role?->name === 'Pengawas Lapangan' && $this->hasProjectAccess($user, $dokumenProyek->proyek_id));

        return $isReviewer
            && $dokumenProyek->status_verifikasi === DokumenVerificationStatus::PendingReview
            && ActivityLog::hasPropertiesColumn()
            && ! ActivityLog::query()
                ->where('subject_type', class_basename(DokumenProyek::class))
                ->where('subject_id', $dokumenProyek->getKey())
                ->whereIn('activity', [
                    'document_review_pass',
                    'document_review_revision_required',
                    'document_review_rejected',
                ])
                ->where('properties->verification_cycle', $dokumenProyek->verification_cycle)
                ->exists();
    }

    public function finalize(User $user, DokumenProyek $dokumenProyek): bool
    {
        return $user->role?->name === 'Direktur'
            && $dokumenProyek->status_verifikasi === DokumenVerificationStatus::PendingReview;
    }

    private function hasProjectAccess(User $user, int $projectId): bool
    {
        return ProjectAccess::hasProjectAccess($user, $projectId);
    }
}
