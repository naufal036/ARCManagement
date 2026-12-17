<?php

namespace App\Http\Controllers;

use App\Models\DocumentWorkflowSubmission;
use App\Models\Rab;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class WorkflowInboxController extends Controller
{
    public function index(): View
    {
        $user = request()->user();
        $documents = Schema::hasTable('document_workflow_submissions')
            ? DocumentWorkflowSubmission::query()->with(['document.proyek', 'submitter'])->where('recipient_id', $user->getKey())->whereIn('status', ['pending', 'awaiting_final'])->latest('submitted_at')->get()
            : collect();
        $rabs = Schema::hasColumn('rabs', 'recipient_id')
            ? Rab::query()->with(['proyek', 'pengaju'])->where('recipient_id', $user->getKey())->where('status_pengajuan', 'submitted')->where('status_validasi', 'pending')->latest('submitted_at')->get()
            : collect();

        return view('workflow-inbox.index', compact('documents', 'rabs'));
    }
}
