<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            return;
        }

        // 1. Catat Login & Logout otomatis jika belum dicatat controller Auth
        Event::listen(Login::class, function (Login $event): void {
            if (! $event->user instanceof User) {
                return;
            }

            $alreadyLogged = ActivityLog::query()
                ->where('user_id', $event->user->id)
                ->where('activity', 'Login')
                ->where('created_at', '>=', now()->subSeconds(3))
                ->exists();

            if (! $alreadyLogged) {
                ActivityLog::record(
                    'Login',
                    'Pengguna berhasil masuk ke dalam sistem.',
                    $event->user,
                    $event->user->id
                );
            }
        });

        Event::listen(Logout::class, function (Logout $event): void {
            if (! $event->user instanceof User) {
                return;
            }

            $alreadyLogged = ActivityLog::query()
                ->where('user_id', $event->user->id)
                ->where('activity', 'Logout')
                ->where('created_at', '>=', now()->subSeconds(3))
                ->exists();

            if (! $alreadyLogged) {
                ActivityLog::record(
                    'Logout',
                    'Pengguna keluar dari sistem.',
                    $event->user,
                    $event->user->id
                );
            }
        });

        // 2. Catat otomatis semua Tambah, Ubah, & Hapus data di seluruh modul
        Event::listen(
            ['eloquent.created: *', 'eloquent.updated: *', 'eloquent.deleted: *'],
            function (string $eventName, array $data): void {
                $model = $data[0] ?? null;

                if (! $model instanceof Model || ! Auth::check()) {
                    return;
                }

                // Hindari looping pada ActivityLog & duplikasi pada User (sudah dicatat di UserController/ProfileController)
                if ($model instanceof ActivityLog || $model instanceof User) {
                    return;
                }

                $actionType = match (true) {
                    str_starts_with($eventName, 'eloquent.created:') => 'created',
                    str_starts_with($eventName, 'eloquent.updated:') => 'updated',
                    str_starts_with($eventName, 'eloquent.deleted:') => 'deleted',
                    default => null,
                };

                if (! $actionType) {
                    return;
                }

                $ignoredColumns = ['updated_at', 'created_at', 'remember_token', 'email_verified_at'];
                $changes = Arr::except($model->getChanges(), array_merge($ignoredColumns, [
                    'password',
                    'two_factor_secret',
                    'two_factor_recovery_codes',
                ]));

                if ($actionType === 'updated' && $changes === []) {
                    return;
                }

                $moduleLabel = $this->resolveModuleLabel($model);
                $itemLabel = $this->resolveItemLabel($model);

                [$activity, $description] = match ($actionType) {
                    'created' => [
                        "Tambah {$moduleLabel}",
                        "Menambahkan {$moduleLabel}: {$itemLabel}.",
                    ],
                    'updated' => [
                        "Update {$moduleLabel}",
                        isset($changes['status'])
                            ? "Memperbarui {$moduleLabel}: {$itemLabel} (status: {$changes['status']})."
                            : "Memperbarui {$moduleLabel}: {$itemLabel}.",
                    ],
                    'deleted' => [
                        "Hapus {$moduleLabel}",
                        "Menghapus {$moduleLabel}: {$itemLabel}.",
                    ],
                };

                try {
                    ActivityLog::record(
                        $activity,
                        $description,
                        $model,
                        Auth::id(),
                        $actionType === 'updated' ? ['changes' => $changes] : []
                    );
                } catch (\Throwable) {
                    // Jangan gagalkan transaksi utama jika pencatatan log bermasalah
                }
            }
        );
    }

    private function resolveModuleLabel(Model $model): string
    {
        $map = [
            'Proyek' => 'Proyek',
            'Klien' => 'Klien',
            'JenisPekerjaan' => 'Jenis Pekerjaan',
            'Contract' => 'Kontrak',
            'ContractAddendum' => 'Addendum Kontrak',
            'ProjectAssignment' => 'Penugasan Proyek',
            'ProjectTask' => 'Tugas Proyek',
            'DokumenProyek' => 'Dokumen Proyek',
            'VersiDokumen' => 'Versi Dokumen',
            'KategoriDokumen' => 'Kategori Dokumen',
            'LaporanPengawasan' => 'Laporan Pengawasan',
            'ProgressProyek' => 'Progres Proyek',
            'WeeklyDocumentation' => 'Dokumentasi Mingguan',
            'WeeklyDocumentationPhoto' => 'Foto Dokumentasi Mingguan',
            'ChecklistItem' => 'Item Checklist',
            'UserReport' => 'Laporan Pengguna',
            'Report' => 'Laporan Pengguna',
            'SystemConfig' => 'Pengaturan Sistem',
            'Role' => 'Role',
        ];

        $class = class_basename($model);

        return $map[$class] ?? Str::headline($class);
    }

    private function resolveItemLabel(Model $model): string
    {
        $candidateFields = [
            'nama_proyek',
            'contract_number',
            'contract_name',
            'addendum_number',
            'task_name',
            'judul_dokumen',
            'nama_dokumen',
            'nomor_dokumen',
            'nama_kategori',
            'nama_klien',
            'nama_pekerjaan',
            'judul_laporan',
            'judul',
            'title',
            'name',
            'nama',
            'role_in_project',
            'item_name',
            'file_name',
            'config_key',
            'deskripsi',
            'description',
        ];

        foreach ($candidateFields as $field) {
            $value = $model->getAttribute($field);
            if (is_scalar($value) && trim((string) $value) !== '') {
                return Str::limit(trim((string) $value), 80);
            }
        }

        return 'ID #' . $model->getKey();
    }
}
