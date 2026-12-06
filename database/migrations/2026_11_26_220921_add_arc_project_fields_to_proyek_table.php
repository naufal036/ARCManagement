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
        $columns = [
            'nama_kegiatan', 'instansi', 'lokasi', 'waktu_pengerjaan',
            'nama_kontrak', 'nilai_kontrak', 'project_type', 'drive_url',
        ];

        $missingColumns = array_values(array_filter($columns, fn (string $column): bool => ! Schema::hasColumn('proyek', $column)));

        if ($missingColumns !== []) {
            Schema::table('proyek', function (Blueprint $table) use ($missingColumns): void {
                foreach ($missingColumns as $column) {
                    match ($column) {
                        'nama_kegiatan' => $table->string('nama_kegiatan')->nullable(),
                        'instansi' => $table->string('instansi')->nullable(),
                        'lokasi' => $table->string('lokasi')->nullable(),
                        'waktu_pengerjaan' => $table->unsignedInteger('waktu_pengerjaan')->nullable(),
                        'nama_kontrak' => $table->string('nama_kontrak')->nullable(),
                        'nilai_kontrak' => $table->decimal('nilai_kontrak', 15, 2)->nullable(),
                        'project_type' => $table->string('project_type')->nullable(),
                        'drive_url' => $table->string('drive_url')->nullable(),
                    };
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('proyek', function (Blueprint $table) {
            $table->dropColumn(['nama_kegiatan', 'instansi', 'lokasi', 'waktu_pengerjaan', 'nama_kontrak', 'nilai_kontrak', 'project_type', 'drive_url']);
        });
    }
};
