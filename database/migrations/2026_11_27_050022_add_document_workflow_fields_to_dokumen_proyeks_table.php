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
        if (! Schema::hasTable('dokumen_proyek')) {
            return;
        }

        Schema::table('dokumen_proyek', function (Blueprint $table): void {
            if (! Schema::hasColumn('dokumen_proyek', 'nomor_dokumen')) {
                $table->string('nomor_dokumen', 100)->nullable()->after('id');
            }

            if (! Schema::hasColumn('dokumen_proyek', 'drive_url')) {
                $table->string('drive_url', 2048)->nullable()->after('deskripsi');
            }
        });

        $hasNomorDokumenUniqueIndex = collect(Schema::getIndexes('dokumen_proyek'))
            ->contains(fn (array $index): bool => $index['unique']
                && $index['columns'] === ['nomor_dokumen']);

        if (Schema::hasColumn('dokumen_proyek', 'nomor_dokumen') && ! $hasNomorDokumenUniqueIndex) {
            Schema::table('dokumen_proyek', function (Blueprint $table): void {
                $table->unique('nomor_dokumen', 'dokumen_proyek_nomor_dokumen_unique');
            });
        }

        if (Schema::hasColumn('dokumen_proyek', 'kategori_dokumen_id')) {
            Schema::table('dokumen_proyek', function (Blueprint $table): void {
                $table->foreignId('kategori_dokumen_id')->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('dokumen_proyek')) {
            return;
        }

        if (Schema::hasColumn('dokumen_proyek', 'nomor_dokumen')) {
            $nomorDokumenUniqueIndex = collect(Schema::getIndexes('dokumen_proyek'))
                ->first(fn (array $index): bool => $index['unique']
                    && $index['columns'] === ['nomor_dokumen']);

            Schema::table('dokumen_proyek', function (Blueprint $table) use ($nomorDokumenUniqueIndex): void {
                if ($nomorDokumenUniqueIndex !== null) {
                    $table->dropUnique($nomorDokumenUniqueIndex['name']);
                }

                $table->dropColumn('nomor_dokumen');
            });
        }

        if (Schema::hasColumn('dokumen_proyek', 'drive_url')) {
            Schema::table('dokumen_proyek', function (Blueprint $table): void {
                $table->dropColumn('drive_url');
            });
        }
    }
};
