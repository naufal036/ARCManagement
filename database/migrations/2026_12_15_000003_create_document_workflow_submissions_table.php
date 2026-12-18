<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('document_workflow_submissions')) return;
        $versionTable = Schema::hasTable('versi_dokumen') ? 'versi_dokumen' : 'versi_dokumens';
        $dokumenTable = Schema::hasTable('dokumen_proyek') ? 'dokumen_proyek' : 'dokumen_proyeks';
        Schema::create('document_workflow_submissions', function (Blueprint $table) use ($dokumenTable, $versionTable): void {
            $table->id();
            $table->foreignId('dokumen_proyek_id')->constrained($dokumenTable)->cascadeOnDelete();
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('version_id')->nullable()->constrained($versionTable)->nullOnDelete();
            $table->string('status', 30)->default('pending');
            $table->string('decision', 30)->nullable();
            $table->text('note')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->index(['recipient_id', 'status']);
            $table->index(['dokumen_proyek_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_workflow_submissions');
    }
};
