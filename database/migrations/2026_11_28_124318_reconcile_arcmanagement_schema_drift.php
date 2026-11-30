<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('roles') && Schema::hasColumn('roles', 'name') && ! Schema::hasColumn('roles', 'nama_role')) {
            Schema::table('roles', function (Blueprint $table): void {
                $table->string('nama_role')->nullable()->after('name');
            });

            DB::table('roles')->whereNull('nama_role')->update(['nama_role' => DB::raw('name')]);
        }

        if (Schema::hasTable('users')) {
            $missingUserColumns = array_values(array_filter([
                ! Schema::hasColumn('users', 'phone') ? 'phone' : null,
                ! Schema::hasColumn('users', 'status') ? 'status' : null,
                ! Schema::hasColumn('users', 'avatar') ? 'avatar' : null,
                ! Schema::hasColumn('users', 'jabatan') ? 'jabatan' : null,
                ! Schema::hasColumn('users', 'jenis_kelamin') ? 'jenis_kelamin' : null,
                ! Schema::hasColumn('users', 'keahlian') ? 'keahlian' : null,
                ! Schema::hasColumn('users', 'tempat_lahir') ? 'tempat_lahir' : null,
                ! Schema::hasColumn('users', 'tanggal_lahir') ? 'tanggal_lahir' : null,
            ]));

            if ($missingUserColumns !== []) {
                Schema::table('users', function (Blueprint $table) use ($missingUserColumns): void {
                    foreach ($missingUserColumns as $column) {
                        match ($column) {
                            'phone' => $table->string('phone', 20)->nullable(),
                            'status' => $table->string('status', 20)->default('active'),
                            'avatar' => $table->string('avatar')->nullable(),
                            'jabatan' => $table->string('jabatan')->nullable(),
                            'jenis_kelamin' => $table->string('jenis_kelamin', 20)->nullable(),
                            'keahlian' => $table->text('keahlian')->nullable(),
                            'tempat_lahir' => $table->string('tempat_lahir', 100)->nullable(),
                            'tanggal_lahir' => $table->date('tanggal_lahir')->nullable(),
                        };
                    }
                });
            }
        }

        if (Schema::hasTable('system_configs')) {
            if (! Schema::hasColumn('system_configs', 'config_key')) {
                Schema::table('system_configs', function (Blueprint $table): void {
                    /**
                     * Backfill first; adding the unique index before the backfill
                     * can fail when legacy names are duplicated.
                     */
                    $table->string('config_key')->nullable()->after('id');
                });
            }

            if (! Schema::hasColumn('system_configs', 'config_value')) {
                Schema::table('system_configs', function (Blueprint $table): void {
                    $table->text('config_value')->nullable()->after('config_key');
                });
            }

            if (! Schema::hasColumn('system_configs', 'description')) {
                Schema::table('system_configs', function (Blueprint $table): void {
                    $table->text('description')->nullable()->after('config_value');
                });
            }

            if (! Schema::hasColumn('system_configs', 'updated_by')) {
                Schema::table('system_configs', function (Blueprint $table): void {
                    $table->foreignId('updated_by')->nullable()->after('description')->constrained('users')->nullOnDelete();
                });
            }

            if (Schema::hasColumn('system_configs', 'nama_pengaturan') && Schema::hasColumn('system_configs', 'config_key')) {
                DB::table('system_configs')
                    ->whereNull('config_key')
                    ->whereNotNull('nama_pengaturan')
                    ->update(['config_key' => DB::raw('nama_pengaturan')]);
            }

            if (Schema::hasColumn('system_configs', 'nilai') && Schema::hasColumn('system_configs', 'config_value')) {
                DB::table('system_configs')
                    ->whereNull('config_value')
                    ->whereNotNull('nilai')
                    ->update(['config_value' => DB::raw('nilai')]);
            }

            $duplicateConfigKeys = DB::table('system_configs')
                ->select('config_key')
                ->whereNotNull('config_key')
                ->groupBy('config_key')
                ->havingRaw('COUNT(*) > 1')
                ->exists();

            if ($duplicateConfigKeys) {
                throw new RuntimeException('Cannot enforce unique system_configs.config_key while duplicate keys exist.');
            }

            $hasUniqueConfigKey = collect(Schema::getIndexes('system_configs'))
                ->contains(fn (array $index): bool => $index['unique']
                    && $index['columns'] === ['config_key']);

            if (Schema::hasColumn('system_configs', 'config_key') && ! $hasUniqueConfigKey) {
                Schema::table('system_configs', function (Blueprint $table): void {
                    $table->unique('config_key', 'system_configs_config_key_unique');
                });
            }

            if (Schema::hasColumn('system_configs', 'nama_pengaturan')) {
                Schema::table('system_configs', function (Blueprint $table): void {
                    $table->string('nama_pengaturan')->nullable()->change();
                });
            }
        }

        if (Schema::hasTable('proyek')) {
            $missingProjectColumns = array_values(array_filter([
                ! Schema::hasColumn('proyek', 'nama_kegiatan') ? 'nama_kegiatan' : null,
                ! Schema::hasColumn('proyek', 'instansi') ? 'instansi' : null,
                ! Schema::hasColumn('proyek', 'lokasi') ? 'lokasi' : null,
                ! Schema::hasColumn('proyek', 'waktu_pengerjaan') ? 'waktu_pengerjaan' : null,
                ! Schema::hasColumn('proyek', 'nama_kontrak') ? 'nama_kontrak' : null,
                ! Schema::hasColumn('proyek', 'nilai_kontrak') ? 'nilai_kontrak' : null,
                ! Schema::hasColumn('proyek', 'anggaran') ? 'anggaran' : null,
                ! Schema::hasColumn('proyek', 'project_type') ? 'project_type' : null,
                ! Schema::hasColumn('proyek', 'drive_url') ? 'drive_url' : null,
            ]));

            if ($missingProjectColumns !== []) {
                Schema::table('proyek', function (Blueprint $table): void {
                    if (! Schema::hasColumn('proyek', 'nama_kegiatan')) {
                        $table->string('nama_kegiatan')->nullable();
                    }
                    if (! Schema::hasColumn('proyek', 'instansi')) {
                        $table->string('instansi')->nullable();
                    }
                    if (! Schema::hasColumn('proyek', 'lokasi')) {
                        $table->string('lokasi')->nullable();
                    }
                    if (! Schema::hasColumn('proyek', 'waktu_pengerjaan')) {
                        $table->unsignedInteger('waktu_pengerjaan')->nullable();
                    }
                    if (! Schema::hasColumn('proyek', 'nama_kontrak')) {
                        $table->string('nama_kontrak')->nullable();
                    }
                    if (! Schema::hasColumn('proyek', 'nilai_kontrak')) {
                        $table->decimal('nilai_kontrak', 15, 2)->nullable();
                    }
                    if (! Schema::hasColumn('proyek', 'anggaran')) {
                        $table->decimal('anggaran', 15, 2)->nullable();
                    }
                    if (! Schema::hasColumn('proyek', 'project_type')) {
                        $table->string('project_type')->nullable();
                    }
                    if (! Schema::hasColumn('proyek', 'drive_url')) {
                        $table->string('drive_url')->nullable();
                    }
                });
            }
        }

        if (Schema::hasTable('dokumen_proyek')) {
            Schema::table('dokumen_proyek', function (Blueprint $table): void {
                if (! Schema::hasColumn('dokumen_proyek', 'nomor_dokumen')) {
                    $table->string('nomor_dokumen', 100)->nullable()->unique()->after('id');
                }
                if (! Schema::hasColumn('dokumen_proyek', 'drive_url')) {
                    $table->string('drive_url', 2048)->nullable()->after('deskripsi');
                }
            });
        }

        if (Schema::hasTable('contracts')) {
            Schema::table('contracts', function (Blueprint $table): void {
                if (! Schema::hasColumn('contracts', 'file_path')) {
                    $table->string('file_path')->nullable();
                }
                if (! Schema::hasColumn('contracts', 'file_name')) {
                    $table->string('file_name')->nullable();
                }
            });
        }

        if (Schema::hasTable('contract_addendums')) {
            Schema::table('contract_addendums', function (Blueprint $table): void {
                if (! Schema::hasColumn('contract_addendums', 'value_before')) {
                    $table->decimal('value_before', 15, 2)->nullable();
                }
                if (! Schema::hasColumn('contract_addendums', 'value_after')) {
                    $table->decimal('value_after', 15, 2)->nullable();
                }
                if (! Schema::hasColumn('contract_addendums', 'new_end_date')) {
                    $table->date('new_end_date')->nullable();
                }
                if (! Schema::hasColumn('contract_addendums', 'file_path')) {
                    $table->string('file_path')->nullable();
                }
                if (! Schema::hasColumn('contract_addendums', 'file_name')) {
                    $table->string('file_name')->nullable();
                }
            });
        }

        if (Schema::hasTable('project_assignments') && ! Schema::hasColumn('project_assignments', 'status')) {
            Schema::table('project_assignments', function (Blueprint $table): void {
                $table->string('status')->default('active');
            });
        }

        if (Schema::hasTable('project_tasks')) {
            Schema::table('project_tasks', function (Blueprint $table): void {
                if (! Schema::hasColumn('project_tasks', 'start_date')) {
                    $table->date('start_date')->nullable();
                }
                if (! Schema::hasColumn('project_tasks', 'priority')) {
                    $table->string('priority')->default('medium');
                }
            });
        }

        if (Schema::hasTable('progress_proyek') && ! Schema::hasColumn('progress_proyek', 'drive_url')) {
            Schema::table('progress_proyek', function (Blueprint $table): void {
                $table->string('drive_url')->nullable();
            });
        }

        if (Schema::hasTable('versi_dokumen')
            && Schema::hasColumn('versi_dokumen', 'nama_file_asli')
            && ! Schema::hasColumn('versi_dokumen', 'nama_file')) {
            Schema::table('versi_dokumen', function (Blueprint $table): void {
                $table->string('nama_file', 255)->nullable();
            });

            DB::table('versi_dokumen')
                ->whereNull('nama_file')
                ->update(['nama_file' => DB::raw('nama_file_asli')]);
        }

        if (! Schema::hasTable('user_reports')) {
            Schema::create('user_reports', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('proyek_id')->nullable()->constrained('proyek')->nullOnDelete();
                $table->string('title');
                $table->string('status')->default('In Progress');
                $table->string('priority')->default('Prioritas II');
                $table->date('due_date')->nullable();
                $table->text('notes')->nullable();
                $table->boolean('is_completed')->default(false);
                $table->timestamps();
                $table->index(['user_id', 'status', 'due_date']);
            });
        }

        if (! Schema::hasTable('weekly_documentations')) {
            Schema::create('weekly_documentations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('proyek_id')->constrained('proyek')->cascadeOnDelete();
                $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
                $table->unsignedInteger('week_number');
                $table->timestamps();
                $table->unique(['proyek_id', 'week_number']);
            });
        }

        if (! Schema::hasTable('weekly_documentation_photos')) {
            Schema::create('weekly_documentation_photos', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('weekly_documentation_id')->constrained('weekly_documentations')->cascadeOnDelete();
                $table->unsignedInteger('slot_index')->nullable();
                $table->string('description')->nullable();
                $table->string('path')->nullable();
                $table->boolean('is_mandatory')->default(false);
                $table->timestamps();
                $table->index(['weekly_documentation_id', 'is_mandatory'], 'weekly_docs_photos_doc_mandatory_idx');
            });
        }
    }

    public function down(): void
    {
        // Schema reconciliation intentionally preserves repaired tables and data.
    }
};
