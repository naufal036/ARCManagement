<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rabs')) {
            Schema::create('rabs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('proyek_id')->unique()->constrained('proyek')->cascadeOnDelete();
                $table->string('status_pengajuan', 30)->default('draft');
                $table->string('status_validasi', 30)->default('pending');
                $table->text('catatan_validasi')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('validated_at')->nullable();
                $table->timestamps();
                $table->index(['status_pengajuan', 'status_validasi']);
            });
        }

        if (! Schema::hasTable('rab_items')) {
            Schema::create('rab_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('rab_id')->constrained('rabs')->cascadeOnDelete();
                $table->string('menu_key', 30)->default('menu_1');
                $table->string('uraian_pekerjaan', 500);
                $table->decimal('nominal_biaya', 18, 2)->default(0);
                $table->unsignedInteger('urutan')->default(0);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['rab_id', 'menu_key', 'urutan']);
            });
        }
    }

    public function down(): void
    {
        // RAB records are business data and are intentionally preserved on rollback.
    }
};
