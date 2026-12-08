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
        if (! Schema::hasTable('rab_items') || ! Schema::hasTable('rabs')) {
            throw new RuntimeException('Apply the RAB schema migration before enabling Kurva S work items.');
        }

        Schema::table('proyek', function (Blueprint $table): void {
            if (! Schema::hasColumn('proyek', 'kabupaten_kota')) {
                $table->string('kabupaten_kota', 150)->nullable()->after('lokasi');
            }

            if (! Schema::hasColumn('proyek', 'provinsi')) {
                $table->string('provinsi', 150)->nullable()->after('kabupaten_kota');
            }
        });

        Schema::table('rab_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('rab_items', 'parent_item_id')) {
                $table->foreignId('parent_item_id')
                    ->nullable()
                    ->after('rab_id')
                    ->constrained('rab_items')
                    ->restrictOnDelete();
            }

            if (! Schema::hasColumn('rab_items', 'is_category')) {
                $table->boolean('is_category')->default(false)->after('parent_item_id');
            }

            if (! Schema::hasColumn('rab_items', 'volume')) {
                $table->decimal('volume', 18, 4)->nullable()->after('nominal_biaya');
            }

            if (! Schema::hasColumn('rab_items', 'satuan')) {
                $table->string('satuan', 50)->nullable()->after('volume');
            }
        });

        if (! Schema::hasTable('kurva_s_weekly_entries')) {
            Schema::create('kurva_s_weekly_entries', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('proyek_id')->constrained('proyek')->cascadeOnDelete();
                $table->foreignId('rab_item_id')->constrained('rab_items')->restrictOnDelete();
                $table->unsignedInteger('week_number');
                $table->decimal('planned_percentage', 7, 4)->nullable();
                $table->decimal('actual_percentage', 7, 4)->nullable();
                $table->text('note')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->unique(['rab_item_id', 'week_number'], 'kurva_s_item_week_unique');
                $table->index(['proyek_id', 'week_number'], 'kurva_s_project_week_index');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kurva_s_weekly_entries');

        if (Schema::hasTable('rab_items')) {
            Schema::table('rab_items', function (Blueprint $table): void {
                if (Schema::hasColumn('rab_items', 'parent_item_id')) {
                    $table->dropForeign(['parent_item_id']);
                    $table->dropColumn('parent_item_id');
                }

                $columns = array_values(array_filter(
                    ['is_category', 'volume', 'satuan'],
                    fn (string $column): bool => Schema::hasColumn('rab_items', $column),
                ));

                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }

        if (Schema::hasTable('proyek')) {
            Schema::table('proyek', function (Blueprint $table): void {
                $columns = array_values(array_filter(
                    ['kabupaten_kota', 'provinsi'],
                    fn (string $column): bool => Schema::hasColumn('proyek', $column),
                ));

                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
