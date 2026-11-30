<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dokumen_proyek', function (Blueprint $table): void {
            if (! Schema::hasColumn('dokumen_proyek', 'status_verifikasi')) {
                $table->string('status_verifikasi', 30)->default('draft')->after('deskripsi');
            }
            if (! Schema::hasColumn('dokumen_proyek', 'verification_cycle')) {
                $table->unsignedInteger('verification_cycle')->default(0)->after('status_verifikasi');
            }
            if (! Schema::hasColumn('dokumen_proyek', 'lock_version')) {
                $table->unsignedInteger('lock_version')->default(0)->after('verification_cycle');
            }
        });

        foreach (['status_verifikasi' => 'draft', 'verification_cycle' => 0, 'lock_version' => 0] as $column => $value) {
            if (Schema::hasColumn('dokumen_proyek', $column)) {
                DB::table('dokumen_proyek')->whereNull($column)->update([$column => $value]);
            }
        }

        Schema::table('dokumen_proyek', function (Blueprint $table): void {
            if (! Schema::hasIndex('dokumen_proyek', 'dokumen_proyek_status_verifikasi_updated_at_index')) {
                $table->index(
                    ['status_verifikasi', 'updated_at'],
                    'dokumen_proyek_status_verifikasi_updated_at_index'
                );
            }
        });

        if (DB::getDriverName() === 'mysql'
            && ! $this->hasCheckConstraint('dokumen_proyek', 'dokumen_proyek_status_verifikasi_check')) {
            DB::statement("ALTER TABLE dokumen_proyek ADD CONSTRAINT dokumen_proyek_status_verifikasi_check CHECK (status_verifikasi IN ('draft', 'pending_review', 'approved', 'rejected', 'revision_required'))");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql'
            && $this->hasCheckConstraint('dokumen_proyek', 'dokumen_proyek_status_verifikasi_check')) {
            DB::statement('ALTER TABLE dokumen_proyek DROP CHECK dokumen_proyek_status_verifikasi_check');
        }

        Schema::table('dokumen_proyek', function (Blueprint $table): void {
            if (Schema::hasIndex('dokumen_proyek', 'dokumen_proyek_status_verifikasi_updated_at_index')) {
                $table->dropIndex('dokumen_proyek_status_verifikasi_updated_at_index');
            }

            $columns = array_values(array_filter([
                Schema::hasColumn('dokumen_proyek', 'status_verifikasi') ? 'status_verifikasi' : null,
                Schema::hasColumn('dokumen_proyek', 'verification_cycle') ? 'verification_cycle' : null,
                Schema::hasColumn('dokumen_proyek', 'lock_version') ? 'lock_version' : null,
            ]));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }

    private function hasCheckConstraint(string $tableName, string $constraintName): bool
    {
        return DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', DB::raw('DATABASE()'))
            ->where('TABLE_NAME', $tableName)
            ->where('CONSTRAINT_NAME', $constraintName)
            ->where('CONSTRAINT_TYPE', 'CHECK')
            ->exists();
    }
};
