<?php

namespace App\Http\Controllers;

use App\Enums\DokumenVerificationStatus;
use App\Models\DokumenProyek;
use App\Services\DokumenWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class DokumenWorkflowController extends Controller
{
    public function __construct(private readonly DokumenWorkflowService $workflowService) {}

    public function submit(Request $request, DokumenProyek $dokumenProyek): RedirectResponse
    {
        $validated = $request->validate([
            'lock_version' => ['required', 'integer', 'min:0'],
            'recipient_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        if (! empty($validated['recipient_id'])) {
            abort_unless(User::query()->whereKey($validated['recipient_id'])->whereHas('role', fn ($query) => $query->whereIn('nama_role', ['Direktur', 'Manager', 'Staf Teknis', 'Staff Teknik']))->exists(), 422, 'Penerima tidak memiliki kewenangan pemeriksaan dokumen.');
        }
        $this->workflowService->submitForReview($dokumenProyek, (int) $validated['lock_version'], $validated['recipient_id'] ?? null);

        return redirect()->route('dokumen-proyek.show', $dokumenProyek)
            ->with('success', 'Dokumen berhasil diajukan untuk pemeriksaan.');
    }

    public function review(Request $request, DokumenProyek $dokumenProyek): RedirectResponse
    {
        $validated = $request->validate([
            'lock_version' => ['required', 'integer', 'min:0'],
            'decision' => ['required', Rule::in(['pass', 'approved', 'revision_required', 'rejected'])],
            'note' => ['nullable', 'string', 'max:2000', 'required_if:decision,revision_required,rejected'],
        ]);

        $this->workflowService->review(
            $dokumenProyek,
            (int) $validated['lock_version'],
            $validated['decision'],
            $validated['note'] ?? null
        );

        return redirect()->route('dokumen-proyek.show', $dokumenProyek)
            ->with('success', 'Hasil pemeriksaan Pengawas Lapangan berhasil disimpan.');
    }

    public function finalize(Request $request, DokumenProyek $dokumenProyek): RedirectResponse
    {
        $validated = $request->validate([
            'lock_version' => ['required', 'integer', 'min:0'],
            'decision' => ['required', Rule::in([
                DokumenVerificationStatus::Approved->value,
                DokumenVerificationStatus::RevisionRequired->value,
                DokumenVerificationStatus::Rejected->value,
            ])],
            'note' => ['nullable', 'string', 'max:2000', 'required_if:decision,revision_required,rejected'],
        ]);

        $this->workflowService->finalize(
            $dokumenProyek,
            (int) $validated['lock_version'],
            $validated['decision'],
            $validated['note'] ?? null
        );

        return redirect()->route('dokumen-proyek.show', $dokumenProyek)
            ->with('success', 'Keputusan akhir Direktur berhasil disimpan.');
    }
}
