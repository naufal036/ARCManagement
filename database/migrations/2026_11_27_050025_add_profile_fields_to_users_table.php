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
        if (! Schema::hasColumn('users', 'phone')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('phone', 20)->nullable()->after('name');
            });
        }

        if (! Schema::hasColumn('users', 'status')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('status', 20)->default('active')->after('phone');
            });
        }

        $columns = [];

        if (! Schema::hasColumn('users', 'jabatan')) {
            $columns[] = 'jabatan';
        }

        if (! Schema::hasColumn('users', 'jenis_kelamin')) {
            $columns[] = 'jenis_kelamin';
        }

        if (! Schema::hasColumn('users', 'keahlian')) {
            $columns[] = 'keahlian';
        }

        if ($columns !== []) {
            Schema::table('users', function (Blueprint $table) use ($columns): void {
                if (in_array('jabatan', $columns, true)) {
                    $table->string('jabatan')->nullable()->after('phone');
                }

                if (in_array('jenis_kelamin', $columns, true)) {
                    $table->string('jenis_kelamin', 20)->nullable()->after('jabatan');
                }

                if (in_array('keahlian', $columns, true)) {
                    $table->text('keahlian')->nullable()->after('jenis_kelamin');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['jabatan', 'jenis_kelamin', 'keahlian']);
        });
    }
};
