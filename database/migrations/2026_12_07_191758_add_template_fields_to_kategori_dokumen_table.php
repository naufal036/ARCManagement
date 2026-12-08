<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('kategori_dokumen')) {
            return;
        }

        Schema::table('kategori_dokumen', function (Blueprint $table): void {
            if (! Schema::hasColumn('kategori_dokumen', 'template_path')) {
                $table->string('template_path', 500)->nullable();
            }
            if (! Schema::hasColumn('kategori_dokumen', 'template_name')) {
                $table->string('template_name', 255)->nullable();
            }
            if (! Schema::hasColumn('kategori_dokumen', 'template_mime')) {
                $table->string('template_mime', 150)->nullable();
            }
            if (! Schema::hasColumn('kategori_dokumen', 'template_size')) {
                $table->unsignedBigInteger('template_size')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Nullable template metadata is retained so rollback never removes file references.
    }
};
