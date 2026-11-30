<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kategori_dokumen', function (Blueprint $table): void {
            if (! Schema::hasColumn('kategori_dokumen', 'kode_kategori')) {
                $table->string('kode_kategori', 40)->nullable()->after('id');
            }
            if (! Schema::hasColumn('kategori_dokumen', 'parent_id')) {
                $table->foreignId('parent_id')
                    ->nullable()
                    ->after('kode_kategori')
                    ->constrained('kategori_dokumen')
                    ->restrictOnDelete();
            } elseif (! Schema::hasForeignKey('kategori_dokumen', 'kategori_dokumen_parent_id_foreign')) {
                $table->foreign('parent_id')
                    ->references('id')
                    ->on('kategori_dokumen')
                    ->restrictOnDelete();
            }
            if (! Schema::hasColumn('kategori_dokumen', 'status')) {
                $table->string('status', 20)->default('active')->after('deskripsi');
            }
        });

        DB::table('kategori_dokumen')
            ->whereNull('kode_kategori')
            ->orderBy('id')
            ->chunkById(500, function ($categories): void {
                foreach ($categories as $category) {
                    DB::table('kategori_dokumen')
                        ->where('id', $category->id)
                        ->update(['kode_kategori' => sprintf('KAT-%06d', $category->id)]);
                }
            });

        DB::table('kategori_dokumen')->whereNull('status')->update(['status' => 'active']);

        Schema::table('kategori_dokumen', function (Blueprint $table): void {
            if (! Schema::hasIndex('kategori_dokumen', 'kategori_dokumen_kode_kategori_unique')) {
                $table->unique('kode_kategori', 'kategori_dokumen_kode_kategori_unique');
            }
            if (! Schema::hasIndex('kategori_dokumen', 'kategori_dokumen_parent_id_status_index')) {
                $table->index(
                    ['parent_id', 'status'],
                    'kategori_dokumen_parent_id_status_index'
                );
            }
        });

        if (DB::getDriverName() === 'mysql'
            && ! $this->hasCheckConstraint('kategori_dokumen', 'kategori_dokumen_status_check')) {
            DB::statement("ALTER TABLE kategori_dokumen ADD CONSTRAINT kategori_dokumen_status_check CHECK (status IN ('active', 'inactive'))");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql'
            && $this->hasCheckConstraint('kategori_dokumen', 'kategori_dokumen_status_check')) {
            DB::statement('ALTER TABLE kategori_dokumen DROP CHECK kategori_dokumen_status_check');
        }

        Schema::table('kategori_dokumen', function (Blueprint $table): void {
            if (Schema::hasIndex('kategori_dokumen', 'kategori_dokumen_kode_kategori_unique')) {
                $table->dropUnique('kategori_dokumen_kode_kategori_unique');
            }
            if (Schema::hasIndex('kategori_dokumen', 'kategori_dokumen_parent_id_status_index')) {
                $table->dropIndex('kategori_dokumen_parent_id_status_index');
            }
            if (Schema::hasForeignKey('kategori_dokumen', 'kategori_dokumen_parent_id_foreign')) {
                $table->dropForeign('kategori_dokumen_parent_id_foreign');
            }

            $columns = array_values(array_filter([
                Schema::hasColumn('kategori_dokumen', 'kode_kategori') ? 'kode_kategori' : null,
                Schema::hasColumn('kategori_dokumen', 'parent_id') ? 'parent_id' : null,
                Schema::hasColumn('kategori_dokumen', 'status') ? 'status' : null,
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
