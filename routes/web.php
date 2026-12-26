<?php

use App\Http\Controllers\AreaController;
use App\Http\Controllers\CheckpointController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvidenceController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\InspectionChecklistItemController;
use App\Http\Controllers\MemberDashboardController;
use App\Http\Controllers\MemberIncidentController;
use App\Http\Controllers\MemberOfflineController;
use App\Http\Controllers\MemberTankInspectionController;
use App\Http\Controllers\PatrolHistoryController;
use App\Http\Controllers\PatrolLogController;
use App\Http\Controllers\PatrolScheduleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\TankInspectionApprovalController;
use App\Http\Controllers\TankInspectionController;
use App\Http\Controllers\TankInspectionSettingsController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Root: redirect ke halaman login
Route::get('/', function () {
    return redirect()->route('login');
});

// ══ Command Center — allowlist Super Admin, Admin, Supervisor ════════════════
Route::middleware(['auth', 'commandcenter'])->group(function () {

    // Dashboard utama
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    // Filter tanggal modal Titik Terlewat
    Route::get('/dashboard/missed-checkpoints', [DashboardController::class, 'missedCheckpoints'])
        ->name('dashboard.missed-checkpoints');

    Route::get('/dashboard/snapshot', [DashboardController::class, 'snapshot'])
        ->name('dashboard.snapshot');

    // Riwayat patroli (Supervisor, Admin, Super Admin)
    Route::get('/patrol-history', [PatrolHistoryController::class, 'index'])
        ->name('patrol-history.index');

    Route::get('/patrol-history/report', [PatrolHistoryController::class, 'report'])
        ->name('patrol-history.report');

    // Laporan patroli & temuan (export Excel)
    Route::get('/reports', [ReportController::class, 'index'])
        ->name('reports.index');

    Route::get('/reports/export', [ReportController::class, 'export'])
        ->name('reports.export');

    // Incidents
    Route::get('/incidents', [IncidentController::class, 'index'])
        ->name('incidents.index');

    // Pengecekan mobil tangki minyak
    Route::get('/tank-inspections', [TankInspectionController::class, 'index'])
        ->name('tank-inspections.index');
    Route::get('/tank-inspections/export', [TankInspectionController::class, 'export'])
        ->name('tank-inspections.export');
    Route::post('/tank-inspections/{tankInspection}/resend-approval', [TankInspectionController::class, 'resendApproval'])
        ->name('tank-inspections.resend-approval');
    Route::patch('/tank-inspections/settings/{channel}', [TankInspectionSettingsController::class, 'toggle'])
        ->whereIn('channel', ['email', 'whatsapp'])
        ->name('tank-inspections.settings.toggle');
    Route::patch('checklist-items/{checklistItem}/toggle-status', [InspectionChecklistItemController::class, 'toggleStatus'])
        ->name('checklist-items.toggle-status');
    Route::resource('checklist-items', InspectionChecklistItemController::class)
        ->parameters(['checklist-items' => 'checklistItem'])
        ->except(['show']);

    // ── Resource routes Command Center ──────────────────────────────────────
    Route::resource('patrol-schedules', PatrolScheduleController::class);
    Route::get('patrol-schedules/{patrol_schedule}/labels', [PatrolScheduleController::class, 'labels'])
        ->name('patrol-schedules.labels');
    Route::resource('areas', AreaController::class);
    Route::get('areas/{area}/checkpoints/labels', [CheckpointController::class, 'labels'])
        ->name('areas.checkpoints.labels');
    Route::patch('areas/{area}/checkpoints/{checkpoint}/regenerate-barcode', [CheckpointController::class, 'regenerateBarcode'])
        ->name('areas.checkpoints.regenerate-barcode');
    Route::resource('areas.checkpoints', CheckpointController::class)
        ->scoped()
        ->except(['index', 'show']);

    // Shift: CRUD + toggle status
    Route::patch('shifts/{shift}/toggle-status', [ShiftController::class, 'toggleStatus'])
        ->name('shifts.toggle-status');
    Route::resource('shifts', ShiftController::class);

    // Petugas (Users)
    Route::patch('petugas/{petuga}/toggle-status', [UserController::class, 'toggleStatus'])
        ->name('petugas.toggle-status');
    Route::post('petugas/{petuga}/impersonate', [ImpersonationController::class, 'store'])
        ->name('petugas.impersonate');
    Route::resource('petugas', UserController::class)
        ->parameters(['petugas' => 'petuga'])
        ->except(['show']);
});

// ══ Member Area — semua role yang sudah login boleh masuk ════════════════════
// restrict.guard di sini TIDAK menghalangi Security Guard karena URL-nya
// diawali /member, sehingga kondisi di middleware tidak terpenuhi.
Route::middleware(['auth', 'restrict.guard'])->group(function () {
    // ── Halaman Beranda member (dashboard data-driven) ──────────────────────
    Route::get('/member', [MemberDashboardController::class, 'index'])
        ->name('member.dashboard');

    // ── Halaman Patroli (scan checkpoint) ───────────────────────────────────
    Route::get('/member/patrol', [PatrolLogController::class, 'patrol'])
        ->name('member.patrol');

    // Snapshot jadwal untuk cache offline PWA member
    Route::get('/member/offline/bootstrap', [MemberOfflineController::class, 'bootstrap'])
        ->name('member.offline.bootstrap');

    // Endpoint scan checkpoint — dipanggil via AJAX/fetch dari frontend
    Route::post('/member/patrol/resolve-barcode', [PatrolLogController::class, 'resolveBarcode'])
        ->middleware('throttle:30,1')
        ->name('member.patrol.resolve-barcode');

    Route::post('/member/patrol/scan', [PatrolLogController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('member.patrol.scan');

    // Endpoint khusus sinkronisasi antrean offline (limit lebih longgar,
    // dipanggil berurutan per item oleh perangkat).
    Route::post('/member/patrol/sync', [PatrolLogController::class, 'store'])
        ->middleware('throttle:60,1')
        ->name('member.patrol.sync');

    // Laporan insiden/temuan dari portal member
    Route::post('/member/incidents', [MemberIncidentController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('member.incidents.store');

    Route::post('/member/incidents/sync', [MemberIncidentController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('member.incidents.sync');

    // ── Pengecekan mobil tangki minyak ──────────────────────────────────────
    Route::get('/member/tank-inspections', [MemberTankInspectionController::class, 'index'])
        ->name('member.tank-inspections.index');

    Route::get('/member/tank-inspections/create', [MemberTankInspectionController::class, 'create'])
        ->name('member.tank-inspections.create');

    Route::post('/member/tank-inspections', [MemberTankInspectionController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('member.tank-inspections.store');

    Route::post('/member/tank-inspections/sync', [MemberTankInspectionController::class, 'store'])
        ->middleware('throttle:60,1')
        ->name('member.tank-inspections.sync');

    Route::get('/member/tank-inspections/{tankInspection}', [MemberTankInspectionController::class, 'show'])
        ->name('member.tank-inspections.show');

    // ── Riwayat scan ────────────────────────────────────────────────────────
    Route::get('/member/riwayat', [PatrolLogController::class, 'index'])
        ->name('member.riwayat');

    Route::get('/member/riwayat/checkpoint', [PatrolLogController::class, 'checkpoints'])
        ->name('member.riwayat.checkpoints');

    // ── Profil ──────────────────────────────────────────────────────────────
    Route::get('/member/profile', function () {
        return view('member.profile', ['user' => auth()->user()->loadMissing('role')]);
    })->name('member.profile');
});

// ══ Profile (Breeze) — semua role yang sudah login ═══════════════════════════
Route::middleware('auth')->group(function () {
    // Foto bukti privat — hanya pemilik atau Command Center.
    Route::get('/media/patrol-log/{patrolLog}/{index?}', [EvidenceController::class, 'patrolLogPhoto'])
        ->whereNumber('index')
        ->name('media.patrol-log');

    Route::get('/media/incident/{incident}/{index?}', [EvidenceController::class, 'incidentPhoto'])
        ->whereNumber('index')
        ->name('media.incident');

    Route::get('/media/tank-inspection-answer/{answer}/{index?}', [EvidenceController::class, 'tankInspectionAnswerPhoto'])
        ->whereNumber('index')
        ->name('media.tank-inspection-answer');

    // Harus di luar restrict.guard agar Security Guard hasil impersonasi bisa kembali.
    Route::post('impersonation/stop', [ImpersonationController::class, 'destroy'])
        ->name('impersonation.stop');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ══ Approval pengecekan mobil tangki via email (signed URL, tanpa login) ════
Route::middleware(['signed', 'throttle:30,1'])->group(function () {
    Route::get('/tank-inspection-approval/{tankInspection}/{action}', [TankInspectionApprovalController::class, 'confirm'])
        ->whereIn('action', ['approve', 'reject'])
        ->name('tank-inspections.approval.confirm');

    Route::post('/tank-inspection-approval/{tankInspection}/{action}', [TankInspectionApprovalController::class, 'process'])
        ->whereIn('action', ['approve', 'reject'])
        ->name('tank-inspections.approval.process');

    Route::get('/media/tank-inspection-answer-signed/{answer}/{index?}', [EvidenceController::class, 'tankInspectionAnswerPhotoSigned'])
        ->whereNumber('index')
        ->name('media.tank-inspection-answer.signed');
});

require __DIR__.'/auth.php';
