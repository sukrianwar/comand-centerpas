<?php

use App\Models\Area;
use App\Models\Checkpoint;
use App\Models\PatrolLog;
use App\Models\PatrolSchedule;
use App\Models\Role;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

function historyTestUserWithRole(string $roleName): User
{
    $role = Role::firstOrCreate(
        ['role_name' => $roleName],
        ['description' => $roleName]
    );

    return User::factory()->create(['role_id' => $role->id]);
}

function historyTestArea(string $code = 'AREA-H1'): Area
{
    return Area::create([
        'area_name' => 'Area '.$code,
        'area_code' => $code,
    ]);
}

function historyTestSchedule(
    Area $area,
    string $name = 'Rute Pagi',
    string $startTime = '08:00:00',
    string $endTime = '12:00:00',
    string $status = 'scheduled',
): PatrolSchedule {
    $shift = Shift::firstOrCreate(
        ['shift_name' => 'Pagi'],
        ['start_time' => '07:00:00', 'end_time' => '15:00:00', 'status' => 'active']
    );

    return PatrolSchedule::create([
        'schedule_name' => $name,
        'area_id' => $area->id,
        'shift_id' => $shift->id,
        'round_number' => 1,
        'start_time' => $startTime,
        'end_time' => $endTime,
        'status' => $status,
    ]);
}

function historyTestReportSchedule(
    Area $area,
    string $name,
    array $checkpointNames,
    string $startTime = '08:00:00',
    string $endTime = '12:00:00',
    string $status = 'scheduled',
): array {
    $schedule = historyTestSchedule($area, $name, $startTime, $endTime, $status);
    $checkpoints = [];

    foreach ($checkpointNames as $index => $checkpointName) {
        $checkpoint = historyTestCheckpoint($area, $checkpointName);
        $schedule->checkpoints()->attach($checkpoint->id, [
            'sequence_number' => $index + 1,
        ]);
        $checkpoints[] = $checkpoint;
    }

    return [$schedule, $checkpoints];
}

function historyTestCheckpoint(Area $area, string $name = 'Pos 1'): Checkpoint
{
    return Checkpoint::create([
        'area_id' => $area->id,
        'checkpoint_name' => $name,
        'status' => 'active',
    ]);
}

function historyTestLog(
    User $guard,
    Area $area,
    string $checkpointName,
    Carbon $scannedAt,
    string $status = 'on_time',
    ?PatrolSchedule $schedule = null,
): PatrolLog {
    $schedule ??= historyTestSchedule($area);
    $checkpoint = historyTestCheckpoint($area, $checkpointName);

    $log = PatrolLog::create([
        'patrol_schedule_id' => $schedule->id,
        'checkpoint_id' => $checkpoint->id,
        'user_id' => $guard->id,
        'scanned_at' => $scannedAt,
        'photo_path' => 'patrol-photos/'.$checkpoint->id.'.jpg',
        'status' => $status,
        'notes' => 'Catatan '.$checkpointName,
    ]);

    foreach (range(1, 3) as $index) {
        $log->photos()->create([
            'photo_path' => 'patrol-photos/'.$checkpoint->id.'-'.$index.'.jpg',
        ]);
    }

    return $log;
}

beforeEach(function () {
    Storage::fake('local');
});

function historyTestCheckpointLog(
    User $guard,
    PatrolSchedule $schedule,
    Checkpoint $checkpoint,
    Carbon $scannedAt,
): PatrolLog {
    $log = PatrolLog::create([
        'patrol_schedule_id' => $schedule->id,
        'checkpoint_id' => $checkpoint->id,
        'user_id' => $guard->id,
        'scanned_at' => $scannedAt,
        'photo_path' => 'patrol-photos/'.$checkpoint->id.'.jpg',
        'status' => 'on_time',
        'notes' => 'Catatan '.$checkpoint->checkpoint_name,
    ]);

    foreach (range(1, 3) as $index) {
        $log->photos()->create([
            'photo_path' => 'patrol-photos/'.$checkpoint->id.'-'.$index.'.jpg',
        ]);
    }

    return $log;
}

test('admin can view patrol history monitoring', function () {
    $admin = historyTestUserWithRole('Admin');
    $guard = historyTestUserWithRole('Security Guard');
    $area = historyTestArea();
    historyTestLog($guard, $area, 'Pos Alpha', now());

    $this->actingAs($admin)
        ->get(route('patrol-history.index'))
        ->assertOk()
        ->assertSee('Riwayat Patroli')
        ->assertSee('Pos Alpha')
        ->assertSee($guard->name)
        ->assertDontSee('Terlambat');
});

test('supervisor and super admin can view patrol history', function (string $roleName) {
    $user = historyTestUserWithRole($roleName);
    $guard = historyTestUserWithRole('Security Guard');
    $area = historyTestArea();
    historyTestLog($guard, $area, 'Pos Beta', now());

    $this->actingAs($user)
        ->get(route('patrol-history.index'))
        ->assertOk()
        ->assertSee('Pos Beta');
})->with(['Supervisor', 'Super Admin']);

test('auditor can not view patrol history', function () {
    $auditor = historyTestUserWithRole('Auditor');

    $this->actingAs($auditor)
        ->get(route('patrol-history.index'))
        ->assertForbidden();
});

test('security guard is redirected from patrol history', function () {
    $guard = historyTestUserWithRole('Security Guard');

    $this->actingAs($guard)
        ->get(route('patrol-history.index'))
        ->assertRedirect(route('member.dashboard'));
});

test('patrol history defaults to today only', function () {
    $this->travelTo(Carbon::parse('2026-11-19 10:00:00'));

    $admin = historyTestUserWithRole('Admin');
    $guard = historyTestUserWithRole('Security Guard');
    $area = historyTestArea();

    historyTestLog($guard, $area, 'Pos Hari Ini', now());
    historyTestLog($guard, $area, 'Pos Kemarin', now()->subDay());

    $this->actingAs($admin)
        ->get(route('patrol-history.index'))
        ->assertOk()
        ->assertSee('Pos Hari Ini')
        ->assertDontSee('Pos Kemarin')
        ->assertViewHas('stats', fn (array $stats) => $stats['total'] === 1);
});

test('patrol history can be filtered by area and search', function () {
    $admin = historyTestUserWithRole('Admin');
    $guardA = historyTestUserWithRole('Security Guard');
    $guardB = historyTestUserWithRole('Security Guard');
    $areaA = historyTestArea('AREA-F1');
    $areaB = historyTestArea('AREA-F2');
    $scheduleA = historyTestSchedule($areaA, 'Rute Alpha');
    $scheduleB = historyTestSchedule($areaB, 'Rute Beta');

    historyTestLog($guardA, $areaA, 'Pos Alpha', now(), 'on_time', $scheduleA);
    historyTestLog($guardB, $areaB, 'Pos Beta', now(), 'on_time', $scheduleB);

    $this->actingAs($admin)
        ->get(route('patrol-history.index', ['area_id' => $areaA->id]))
        ->assertOk()
        ->assertSee('Pos Alpha')
        ->assertDontSee('Pos Beta')
        ->assertViewHas('stats', fn (array $stats) => $stats['total'] === 1 && $stats['routes'] === 1);

    $this->actingAs($admin)
        ->get(route('patrol-history.index', ['search' => 'Alpha']))
        ->assertOk()
        ->assertSee('Pos Alpha')
        ->assertDontSee('Pos Beta');
});

test('patrol history detail data includes photos and shift', function () {
    $admin = historyTestUserWithRole('Admin');
    $guard = historyTestUserWithRole('Security Guard');
    $area = historyTestArea();
    $log = historyTestLog($guard, $area, 'Pos Detail', now());

    $this->actingAs($admin)
        ->get(route('patrol-history.index'))
        ->assertOk()
        ->assertViewHas('logsJson', function (array $logs) use ($log, $area) {
            $detail = collect($logs)->firstWhere('id', $log->id);

            return $detail !== null
                && $detail['checkpoint'] === 'Pos Detail'
                && $detail['area'] === $area->area_name
                && $detail['shift'] === 'Pagi'
                && $detail['status'] === 'Selesai'
                && count($detail['photo_urls']) === 3;
        });
});

test('dashboard shows the patrol history link for authorized roles only', function () {
    $admin = historyTestUserWithRole('Admin');
    $auditor = historyTestUserWithRole('Auditor');

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee(route('patrol-history.index'), false);

    $this->actingAs($auditor)
        ->get(route('dashboard'))
        ->assertForbidden();
});

test('patrol history can filter by operational date range and show all history when dates are cleared', function () {
    $this->travelTo(Carbon::parse('2026-11-19 12:00:00'));

    $admin = historyTestUserWithRole('Admin');
    $guard = historyTestUserWithRole('Security Guard');
    $area = historyTestArea();

    historyTestLog($guard, $area, 'Pos Tanggal 17', Carbon::parse('2026-11-17 09:00:00'));
    historyTestLog($guard, $area, 'Pos Tanggal 18', Carbon::parse('2026-11-18 09:00:00'));
    historyTestLog($guard, $area, 'Pos Tanggal 19', Carbon::parse('2026-11-19 09:00:00'));

    $filtered = $this->actingAs($admin)
        ->get(route('patrol-history.index', [
            'date_from' => '2026-11-18',
            'date_to' => '2026-11-18',
        ]))
        ->assertOk()
        ->assertSee('Pos Tanggal 18')
        ->assertDontSee('Pos Tanggal 17')
        ->assertDontSee('Pos Tanggal 19');

    expect($filtered->viewData('stats')['total'])->toBe(1);

    $allDates = $this->actingAs($admin)
        ->get('/patrol-history?date_from=&date_to=')
        ->assertOk()
        ->assertSee('Pos Tanggal 17')
        ->assertSee('Pos Tanggal 18')
        ->assertSee('Pos Tanggal 19');

    expect($allDates->viewData('stats')['total'])->toBe(3);
});

test('patrol history shows validation errors and preserves invalid filter input', function () {
    $this->travelTo(Carbon::parse('2026-11-19 12:00:00'));

    $admin = historyTestUserWithRole('Admin');

    $response = $this->actingAs($admin)
        ->from(route('patrol-history.index'))
        ->get(route('patrol-history.index', [
            'date_from' => '2026-11-19',
            'date_to' => '2026-11-18',
        ]));

    $response->assertRedirect(route('patrol-history.index'))
        ->assertSessionHasErrors('date_to');

    $this->actingAs($admin)
        ->get(route('patrol-history.index'))
        ->assertOk()
        ->assertSee('Filter tidak valid')
        ->assertSee('value="2026-11-19"', false)
        ->assertSee('value="2026-11-18"', false);
});

test('patrol history pagination keeps date filters', function () {
    $this->travelTo(Carbon::parse('2026-11-19 12:00:00'));

    $admin = historyTestUserWithRole('Admin');
    $guard = historyTestUserWithRole('Security Guard');
    $area = historyTestArea();
    $schedule = historyTestSchedule($area, 'Rute Pagination');

    foreach (range(1, 21) as $index) {
        historyTestLog(
            $guard,
            $area,
            'Pos Pagination '.$index,
            Carbon::parse('2026-11-19 09:00:00')->addMinutes($index),
            'on_time',
            $schedule
        );
    }

    $filters = [
        'date_from' => '2026-11-19',
        'date_to' => '2026-11-19',
    ];

    $firstPage = $this->actingAs($admin)
        ->get(route('patrol-history.index', $filters))
        ->assertOk()
        ->assertSee('date_from=2026-11-19', false);

    $firstPage->assertViewHas('logs', fn ($logs) => $logs->total() === 21
        && $logs->count() === 20
        && $logs->currentPage() === 1);

    $this->actingAs($admin)
        ->get(route('patrol-history.index', $filters + ['page' => 2]))
        ->assertOk()
        ->assertViewHas('logs', fn ($logs) => $logs->total() === 21
            && $logs->count() === 1
            && $logs->currentPage() === 2);
});

test('patrol report shows completed and unfinished checkpoints', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 08:00:00'));

    $admin = historyTestUserWithRole('Admin');
    $guard = historyTestUserWithRole('Security Guard');
    $area = historyTestArea('AREA-REPORT');

    [$schedule, $checkpoints] = historyTestReportSchedule($area, 'Rute Report', [
        'CP Report 1',
        'CP Report 2',
    ]);

    Carbon::setTestNow(Carbon::parse('2026-11-19 10:00:00'));
    historyTestCheckpointLog($guard, $schedule, $checkpoints[0], Carbon::parse('2026-11-19 09:00:00'));

    $response = $this->actingAs($admin)
        ->get(route('patrol-history.report'))
        ->assertOk()
        ->assertSee('Report Patroli')
        ->assertSee('CP Report 1')
        ->assertSee('CP Report 2')
        ->assertSee('Selesai')
        ->assertSee('Menunggu')
        ->assertDontSee('Terlambat');

    $report = $response->viewData('report');

    expect($report['summary'])->toMatchArray([
        'total' => 2,
        'selesai' => 1,
        'menunggu' => 1,
        'terlewat' => 0,
        'progress' => 50,
    ]);

    expect($report['route_count'])->toBe(1);
});

test('patrol report marks unscanned checkpoints as missed on past dates', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-13 08:00:00'));

    $admin = historyTestUserWithRole('Admin');
    $area = historyTestArea('AREA-PAST');

    historyTestReportSchedule($area, 'Rute Past', [
        'CP Past 1',
        'CP Past 2',
    ]);

    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    $response = $this->actingAs($admin)
        ->get(route('patrol-history.report', ['date' => '2026-11-18']))
        ->assertOk()
        ->assertSee('CP Past 1')
        ->assertSee('CP Past 2')
        ->assertSee('Terlewat');

    expect($response->viewData('report')['summary'])->toMatchArray([
        'total' => 2,
        'selesai' => 0,
        'menunggu' => 0,
        'terlewat' => 2,
    ]);
});

test('patrol report uses operational date for overnight shifts', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-13 12:00:00'));

    $admin = historyTestUserWithRole('Admin');
    $guard = historyTestUserWithRole('Security Guard');
    $area = historyTestArea('AREA-NIGHT-REPORT');

    [$schedule, $checkpoints] = historyTestReportSchedule(
        $area,
        'Rute Malam Report',
        ['CP Malam Report 1', 'CP Malam Report 2'],
        '20:00:00',
        '08:00:00'
    );

    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));
    historyTestCheckpointLog($guard, $schedule, $checkpoints[0], Carbon::parse('2026-11-19 02:00:00'));

    $response = $this->actingAs($admin)
        ->get(route('patrol-history.report', ['date' => '2026-11-18']))
        ->assertOk();

    expect($response->viewData('report')['summary'])->toMatchArray([
        'total' => 2,
        'selesai' => 1,
        'menunggu' => 0,
        'terlewat' => 1,
    ]);
});

test('patrol report can be filtered by area and status', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 08:00:00'));

    $admin = historyTestUserWithRole('Admin');
    $guard = historyTestUserWithRole('Security Guard');
    $areaA = historyTestArea('AREA-REPORT-A');
    $areaB = historyTestArea('AREA-REPORT-B');

    [$scheduleA, $checkpointsA] = historyTestReportSchedule($areaA, 'Rute Report A', [
        'CP Report A1',
        'CP Report A2',
    ]);
    historyTestReportSchedule($areaB, 'Rute Report B', ['CP Report B1']);

    Carbon::setTestNow(Carbon::parse('2026-11-19 10:00:00'));
    historyTestCheckpointLog($guard, $scheduleA, $checkpointsA[0], Carbon::parse('2026-11-19 09:00:00'));

    $this->actingAs($admin)
        ->get(route('patrol-history.report', ['area_id' => $areaA->id]))
        ->assertOk()
        ->assertSee('CP Report A1')
        ->assertSee('CP Report A2')
        ->assertDontSee('CP Report B1');

    $this->actingAs($admin)
        ->get(route('patrol-history.report', [
            'area_id' => $areaA->id,
            'status' => 'menunggu',
        ]))
        ->assertOk()
        ->assertSee('CP Report A2')
        ->assertDontSee('CP Report A1')
        ->assertDontSee('CP Report B1');
});

test('patrol report follows history access rules and validates the date', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    $admin = historyTestUserWithRole('Admin');
    $auditor = historyTestUserWithRole('Auditor');
    $guard = historyTestUserWithRole('Security Guard');

    $this->actingAs($admin)
        ->get(route('patrol-history.report'))
        ->assertOk();

    $this->actingAs($auditor)
        ->get(route('patrol-history.report'))
        ->assertForbidden();

    $this->actingAs($guard)
        ->get(route('patrol-history.report'))
        ->assertRedirect(route('member.dashboard'));

    $this->actingAs($admin)
        ->from(route('patrol-history.report'))
        ->get(route('patrol-history.report', ['date' => '2026-11-20']))
        ->assertRedirect(route('patrol-history.report'))
        ->assertSessionHasErrors('date');
});
