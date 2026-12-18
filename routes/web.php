<?php

use App\Http\Controllers\ChecklistItemController;
use App\Http\Controllers\ContractAddendumController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DokumenProyekController;
use App\Http\Controllers\DokumenWorkflowController;
use App\Http\Controllers\JenisPekerjaanController;
use App\Http\Controllers\KategoriDokumenController;
use App\Http\Controllers\KlienController;
use App\Http\Controllers\KurvaSController;
use App\Http\Controllers\LaporanArsipDokumenController;
use App\Http\Controllers\LaporanDokumentasiController;
use App\Http\Controllers\LaporanPengawasanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgressProyekController;
use App\Http\Controllers\ProjectAssignmentController;
use App\Http\Controllers\ProjectRabController;
use App\Http\Controllers\ProjectRecapController;
use App\Http\Controllers\ProjectScheduleController;
use App\Http\Controllers\ProjectSelectionController;
use App\Http\Controllers\ProjectTaskController;
use App\Http\Controllers\ProyekController;
use App\Http\Controllers\SystemConfigController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserReportController;
use App\Http\Controllers\VersiDokumenController;
use App\Http\Controllers\WeeklyDocumentationController;
use App\Http\Controllers\WeeklyDocumentationPhotoController;
use App\Http\Controllers\WeeklyDocumentationRoomController;
use App\Http\Controllers\WorkflowInboxController;
use App\Models\ProgressDokumentasi;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('auth')->get('/storage/{path}', function (string $path) {
    $normalizedPath = ltrim($path, '/');

    if ($normalizedPath === '' || str_contains($normalizedPath, '..') || ! Storage::disk('public')->exists($normalizedPath)) {
        abort(404);
    }

    return response()->file(storage_path('app/public/' . $normalizedPath));
})->where('path', '.*')->name('storage.public');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified', 'navigation.access'])
    ->name('dashboard');

Route::middleware(['auth', 'navigation.access'])->group(function () {
    Route::model('dokumentasi', ProgressDokumentasi::class);
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/locale', [ProfileController::class, 'updateLocale'])->name('profile.locale.update');
    Route::delete('/profile/avatar', [ProfileController::class, 'removeAvatar'])->name('profile.avatar.destroy');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/project-selection/{target}', [ProjectSelectionController::class, 'index'])->name('project-selection.index');
    Route::get('/project-selection/{target}/{proyek}/open', [ProjectSelectionController::class, 'open'])->name('project-selection.open');
    Route::get('/proyek/{proyek}/rab', [ProjectRabController::class, 'show'])->name('project-rab.show');
    Route::put('/proyek/{proyek}/rab', [ProjectRabController::class, 'update'])->name('project-rab.update');
    Route::post('/proyek/{proyek}/rab/submit', [ProjectRabController::class, 'submit'])->name('project-rab.submit');
    Route::post('/proyek/{proyek}/rab/validation', [ProjectRabController::class, 'validateRab'])->name('project-rab.validation');
    Route::get('/proyek/{proyek}/jadwal-kegiatan', [ProjectScheduleController::class, 'show'])->name('project-schedule.show');
    Route::get('/proyek/{proyek}/kurva-s', [KurvaSController::class, 'show'])->name('kurva-s.show');
    Route::post('/proyek/{proyek}/kurva-s/items', [KurvaSController::class, 'storeItem'])->name('kurva-s.items.store');
    Route::put('/proyek/{proyek}/kurva-s/items/{item}', [KurvaSController::class, 'updateItem'])->name('kurva-s.items.update');
    Route::delete('/proyek/{proyek}/kurva-s/items/{item}', [KurvaSController::class, 'destroyItem'])->name('kurva-s.items.destroy');
    Route::put('/proyek/{proyek}/kurva-s/weeks', [KurvaSController::class, 'storeWeekly'])->name('kurva-s.weeks.store');
    Route::post('/proyek/{proyek}/kurva-s/weeks/extend', [KurvaSController::class, 'extendWeek'])->name('kurva-s.weeks.extend');
    Route::get('/proyek/{proyek}/kurva-s/export/xlsx', [KurvaSController::class, 'exportExcel'])->name('kurva-s.export.xlsx');
    Route::get('/proyek/{proyek}/kurva-s/export/pdf', [KurvaSController::class, 'exportPdf'])->name('kurva-s.export.pdf');
    Route::get('/rekapitulasi', [ProjectRecapController::class, 'index'])
        ->middleware('role:Admin,Direktur,Manager,Staf Teknis,Staff Teknik,Staff Administrasi')
        ->name('project-recap.index');

    Route::middleware('role:Admin,Direktur')->group(function () {
        Route::resource('users', UserController::class);
        Route::patch('/users/{user}/archive', [UserController::class, 'archive'])->name('users.archive');
        Route::patch('/users/{user}/restore', [UserController::class, 'restore'])->name('users.restore');
    });

    Route::get('/settings', [SystemConfigController::class, 'index'])
        ->middleware('role:Admin,Direktur')
        ->name('settings.index');
    Route::middleware('role:Admin,Direktur')->group(function () {
        Route::post('/settings', [SystemConfigController::class, 'update'])->name('settings.update');
    });

    Route::resource('klien', KlienController::class);
    Route::resource('jenis-pekerjaan', JenisPekerjaanController::class)
        ->parameters(['jenis-pekerjaan' => 'jenisPekerjaan']);
    Route::post('jenis-pekerjaan/{jenisPekerjaan}/toggle', [JenisPekerjaanController::class, 'toggle'])
        ->name('jenis-pekerjaan.toggle');

    Route::resource('proyek', ProyekController::class);
    Route::delete('proyek/{proyek}/cover', [ProyekController::class, 'removeCover'])
        ->name('proyek.cover.destroy');

    Route::resource('contract', ContractController::class);
    Route::get('contract/{contract}/file', [ContractController::class, 'download'])
        ->name('contract.file.download');
    Route::post('contract/{contract}/addendums', [ContractAddendumController::class, 'store'])
        ->name('contract.addendums.store');
    Route::put('contract/{contract}/addendums/{contractAddendum}', [ContractAddendumController::class, 'update'])
        ->name('contract.addendums.update');
    Route::delete('contract/{contract}/addendums/{contractAddendum}', [ContractAddendumController::class, 'destroy'])
        ->name('contract.addendums.destroy');
    Route::get('contract/{contract}/addendums/{contractAddendum}/file', [ContractAddendumController::class, 'download'])
        ->name('contract.addendums.file.download');

    Route::resource('project-assignment', ProjectAssignmentController::class)
        ->parameters(['project-assignment' => 'projectAssignment']);
    Route::get('project-assignment/{projectAssignment}/documents/{document}/view', [ProjectAssignmentController::class, 'viewDocument'])
        ->name('project-assignment.documents.view');
    Route::get('project-assignment/{projectAssignment}/documents/{document}/download', [ProjectAssignmentController::class, 'downloadDocument'])
        ->name('project-assignment.documents.download');
    Route::resource('project-task', ProjectTaskController::class)
        ->parameters(['project-task' => 'projectTask']);
    Route::patch('project-task/{projectTask}/complete', [ProjectTaskController::class, 'complete'])
        ->name('project-task.complete');
    Route::patch('project-task/{projectTask}/cancel', [ProjectTaskController::class, 'cancel'])
        ->name('project-task.cancel');

    Route::get('/reports', [UserReportController::class, 'index'])->name('reports.index');
    Route::get('/workflow-inbox', [WorkflowInboxController::class, 'index'])->name('workflow-inbox.index');
    Route::post('/reports', [UserReportController::class, 'store'])->name('reports.store');
    Route::put('/reports/{report}', [UserReportController::class, 'update'])->name('reports.update');
    Route::delete('/reports/{report}', [UserReportController::class, 'destroy'])->name('reports.destroy');

    Route::get('/proyek/{proyek}/checklist', [ChecklistItemController::class, 'index'])->name('checklist.index');
    Route::post('/proyek/{proyek}/checklist', [ChecklistItemController::class, 'store'])->name('checklist.store');
    Route::put('/proyek/{proyek}/checklist/{checklist}', [ChecklistItemController::class, 'update'])->name('checklist.update');
    Route::delete('/proyek/{proyek}/checklist/{checklist}', [ChecklistItemController::class, 'destroy'])->name('checklist.destroy');

    Route::get('/laporan-dokumentasi', [LaporanDokumentasiController::class, 'index'])
        ->name('laporan-dokumentasi.index');

    Route::resource('laporan-pengawasan', LaporanPengawasanController::class)
        ->parameters(['laporan-pengawasan' => 'laporanPengawasan']);
    Route::get('laporan-pengawasan/{laporanPengawasan}/photos/{photo}/view', [LaporanPengawasanController::class, 'viewPhoto'])
        ->name('laporan-pengawasan.photos.view');

    Route::resource('kategori-dokumen', KategoriDokumenController::class)
        ->except(['show'])
        ->parameters(['kategori-dokumen' => 'kategoriDokumen']);
    Route::put('kategori-dokumen/{kategoriDokumen}/template', [KategoriDokumenController::class, 'uploadTemplate'])
        ->name('kategori-dokumen.template.update');
    Route::delete('kategori-dokumen/{kategoriDokumen}/template', [KategoriDokumenController::class, 'deleteTemplate'])
        ->name('kategori-dokumen.template.destroy');
    Route::get('proyek/{proyek}/kategori-dokumen/{kategoriDokumen}/template/view', [KategoriDokumenController::class, 'viewTemplate'])
        ->name('project-document-template.view');
    Route::get('proyek/{proyek}/kategori-dokumen/{kategoriDokumen}/template/download', [KategoriDokumenController::class, 'downloadTemplate'])
        ->name('project-document-template.download');
    Route::resource('dokumen-proyek', DokumenProyekController::class)
        ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])
        ->parameters(['dokumen-proyek' => 'dokumenProyek']);
    Route::post('dokumen-proyek/{dokumenProyek}/workflow/submit', [DokumenWorkflowController::class, 'submit'])
        ->name('dokumen-proyek.workflow.submit');
    Route::post('dokumen-proyek/{dokumenProyek}/workflow/review', [DokumenWorkflowController::class, 'review'])
        ->name('dokumen-proyek.workflow.review');
    Route::post('dokumen-proyek/{dokumenProyek}/workflow/finalize', [DokumenWorkflowController::class, 'finalize'])
        ->name('dokumen-proyek.workflow.finalize');
    Route::post('dokumen-proyek/{dokumenProyek}/versi', [VersiDokumenController::class, 'store'])
        ->name('dokumen-proyek.versi.store');
    Route::get('versi-dokumen/{versiDokumen}/view', [VersiDokumenController::class, 'view'])
        ->name('versi-dokumen.view');
    Route::get('versi-dokumen/{versiDokumen}/download', [VersiDokumenController::class, 'download'])
        ->name('versi-dokumen.download');
    Route::get('laporan-arsip-dokumen', [LaporanArsipDokumenController::class, 'index'])
        ->name('laporan-arsip-dokumen.index');
    Route::get('laporan-arsip-dokumen/export/excel', [LaporanArsipDokumenController::class, 'exportExcel'])
        ->name('laporan-arsip-dokumen.export.xlsx');
    Route::get('laporan-arsip-dokumen/export/pdf', [LaporanArsipDokumenController::class, 'exportPdf'])
        ->name('laporan-arsip-dokumen.export.pdf');

    Route::post('progress-proyek/{progressProyek}/dokumentasi', [ProgressProyekController::class, 'storeDocumentation'])
        ->name('progress-proyek.dokumentasi.store');
    Route::get('progress-proyek/{progressProyek}/dokumentasi/{dokumentasi}/view', [ProgressProyekController::class, 'viewDocumentation'])
        ->name('progress-proyek.dokumentasi.view');
    Route::get('progress-proyek/{progressProyek}/dokumentasi/{dokumentasi}/download', [ProgressProyekController::class, 'downloadDocumentation'])
        ->name('progress-proyek.dokumentasi.download');
    Route::post('progress-proyek/weekly', [ProgressProyekController::class, 'weeklyStore'])
        ->name('progress-proyek.weekly.store');
    Route::patch('progress-proyek/{progressProyek}/weekly', [ProgressProyekController::class, 'weeklyUpdate'])
        ->name('progress-proyek.weekly.update');
    Route::resource('progress-proyek', ProgressProyekController::class)
        ->parameters(['progress-proyek' => 'progressProyek'])
        ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']);
    Route::get('proyek/{proyek}/progress/export-pdf', [ProgressProyekController::class, 'exportPdf'])
        ->name('progress-proyek.export-pdf');
    Route::post('progress-proyek/{progressProyek}/submit', [ProgressProyekController::class, 'submit'])
        ->name('progress-proyek.submit');
    Route::post('progress-proyek/{progressProyek}/review', [ProgressProyekController::class, 'review'])
        ->name('progress-proyek.review');

    Route::get('/weekly-documentation', [WeeklyDocumentationController::class, 'index'])
        ->name('weekly-documentation.index');
    Route::post('/proyek/{proyek}/weekly-documentation', [WeeklyDocumentationController::class, 'store'])
        ->name('weekly-documentation.store');
    Route::get('/weekly-documentation/{weeklyDocumentation}', [WeeklyDocumentationController::class, 'show'])
        ->name('weekly-documentation.show');
    Route::post('/weekly-documentation/{weeklyDocumentation}/rooms', [WeeklyDocumentationRoomController::class, 'store'])
        ->name('weekly-documentation.rooms.store');
    Route::get('/weekly-documentation/{weeklyDocumentation}/rooms/{room}', [WeeklyDocumentationRoomController::class, 'show'])
        ->name('weekly-documentation.rooms.show');
    Route::patch('/weekly-documentation/{weeklyDocumentation}/rooms/{room}', [WeeklyDocumentationRoomController::class, 'update'])
        ->name('weekly-documentation.rooms.update');
    Route::delete('/weekly-documentation/{weeklyDocumentation}/rooms/{room}', [WeeklyDocumentationRoomController::class, 'destroy'])
        ->name('weekly-documentation.rooms.destroy');
    Route::post('/weekly-documentation/{weeklyDocumentation}/photos', [WeeklyDocumentationPhotoController::class, 'update'])
        ->name('weekly-documentation.photos.update');
    Route::post('/weekly-documentation/photos', [WeeklyDocumentationPhotoController::class, 'store'])
        ->name('weekly-documentation.photos.store');
    Route::get('/weekly-documentation/photos/{photo}/view', [WeeklyDocumentationPhotoController::class, 'view'])
        ->name('weekly-documentation.photos.view');
    Route::get('/weekly-documentation/photos/{photo}/download', [WeeklyDocumentationPhotoController::class, 'download'])
        ->name('weekly-documentation.photos.download');
    Route::patch('/weekly-documentation/photos/{photo}', [WeeklyDocumentationPhotoController::class, 'updateSingle'])
        ->name('weekly-documentation.photos.update-single');
    Route::delete('/weekly-documentation/photos/{photo}', [WeeklyDocumentationPhotoController::class, 'destroy'])
        ->name('weekly-documentation.photos.destroy');
});

require __DIR__.'/auth.php';
