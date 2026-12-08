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
        if (! Schema::hasTable('project_assignments')) {
            return;
        }

        $columns = Schema::getColumnListing('project_assignments');
        Schema::table('project_assignments', function (Blueprint $table) use ($columns): void {
            if (! in_array('npwp_path', $columns, true)) {
                $table->string('npwp_path')->nullable();
            }
            if (! in_array('npwp_file_name', $columns, true)) {
                $table->string('npwp_file_name')->nullable()->after('npwp_path');
            }
            if (! in_array('skk_path', $columns, true)) {
                $table->string('skk_path')->nullable()->after('npwp_file_name');
            }
            if (! in_array('skk_file_name', $columns, true)) {
                $table->string('skk_file_name')->nullable()->after('skk_path');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('project_assignments')) {
            return;
        }

        $columns = array_values(array_filter([
            'skk_file_name', 'skk_path', 'npwp_file_name', 'npwp_path',
        ], fn (string $column): bool => Schema::hasColumn('project_assignments', $column)));

        if ($columns !== []) {
            Schema::table('project_assignments', fn (Blueprint $table) => $table->dropColumn($columns));
        }
    }
};
