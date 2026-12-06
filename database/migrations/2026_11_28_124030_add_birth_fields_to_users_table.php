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
        if (! Schema::hasColumn('users', 'tempat_lahir')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('tempat_lahir', 100)->nullable()->after('name');
            });
        }

        if (! Schema::hasColumn('users', 'tanggal_lahir')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->date('tanggal_lahir')->nullable()->after('tempat_lahir');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $columns = array_values(array_filter([
            Schema::hasColumn('users', 'tempat_lahir') ? 'tempat_lahir' : null,
            Schema::hasColumn('users', 'tanggal_lahir') ? 'tanggal_lahir' : null,
        ]));

        if ($columns !== []) {
            Schema::table('users', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }
};
