<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            'contracts' => ['file_path', 'file_name'],
            'contract_addendums' => ['value_before', 'value_after', 'new_end_date', 'file_path', 'file_name'],
            'project_assignments' => ['status'],
            'project_tasks' => ['start_date', 'priority'],
        ];

        foreach ($columns as $tableName => $tableColumns) {
            $missingColumns = array_values(array_filter(
                $tableColumns,
                fn (string $column): bool => ! Schema::hasColumn($tableName, $column),
            ));

            if ($missingColumns === []) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName, $missingColumns): void {
                foreach ($missingColumns as $column) {
                    match ($tableName.'::'.$column) {
                        'contracts::file_path' => $table->string('file_path')->nullable(),
                        'contracts::file_name' => $table->string('file_name')->nullable(),
                        'contract_addendums::value_before' => $table->decimal('value_before', 15, 2)->nullable(),
                        'contract_addendums::value_after' => $table->decimal('value_after', 15, 2)->nullable(),
                        'contract_addendums::new_end_date' => $table->date('new_end_date')->nullable(),
                        'contract_addendums::file_path' => $table->string('file_path')->nullable(),
                        'contract_addendums::file_name' => $table->string('file_name')->nullable(),
                        'project_assignments::status' => $table->string('status')->default('active'),
                        'project_tasks::start_date' => $table->date('start_date')->nullable(),
                        'project_tasks::priority' => $table->string('priority')->default('medium'),
                    };
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('project_tasks', function (Blueprint $table) {
            $table->dropColumn(['start_date', 'priority']);
        });

        Schema::table('project_assignments', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('contract_addendums', function (Blueprint $table) {
            $table->dropColumn([
                'value_before',
                'value_after',
                'new_end_date',
                'file_path',
                'file_name',
            ]);
        });

        Schema::table('contracts', function (Blueprint $table) {
            $table->dropColumn(['file_path', 'file_name']);
        });
    }
};
