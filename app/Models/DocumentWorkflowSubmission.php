<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentWorkflowSubmission extends Model
{
    protected $fillable = ['dokumen_proyek_id', 'submitted_by', 'recipient_id', 'version_id', 'status', 'decision', 'note', 'submitted_at', 'decided_at'];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'decided_at' => 'datetime'];
    }

    public function document(): BelongsTo { return $this->belongsTo(DokumenProyek::class, 'dokumen_proyek_id'); }
    public function submitter(): BelongsTo { return $this->belongsTo(User::class, 'submitted_by'); }
    public function recipient(): BelongsTo { return $this->belongsTo(User::class, 'recipient_id'); }
    public function version(): BelongsTo { return $this->belongsTo(VersiDokumen::class, 'version_id'); }
}
