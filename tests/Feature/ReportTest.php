<?php

use App\Models\Area;
use App\Models\Checkpoint;
use App\Models\Incident;
use App\Models\PatrolLog;
use App\Models\PatrolSchedule;
use App\Models\Role;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;

function reportTestUserWithRole(string $roleName): User
{
    $role = Role::firstOrCreate(
        ['role_name' => $roleName],
        ['description' => $roleName]
    );

    return User::factory()->create(['role_id' => $role->id]);
}

function reportTestArea(string $code): Area
{
    return Area::create([
        'area_name' => 'Area '.$code,
        'area_code' => $code,
    ]);
}

function reportTestShift(string $name, string $start, string $end): Shift
{
    return Shift::firstOrCreate(
        ['shift_name' => $name],
        ['start_time' => $start, 'end_time' => $end, 'status' => 'active']
    );
}

function reportTestSchedule(
    Area $area,
    Shift $shift,
    array $checkpointNames,
    string $startTime = '08:00:00',
    string $endTime = '12:00:00'
): array {
    $schedule = PatrolSchedule::create([
        'schedule_name' => 'Rute '.$shift->shift_name.' '.$area->area_code,
        'area_id' => $area->id,
        'shift_id' => $shift->id,
        'round_number' => 1,
        'start_time' => $startTime,
        'end_time' => $endTime,
        'status' => 'scheduled',
    ]);

    $checkpoints = [];

    foreach ($checkpointNames as $index => $name) {
        $checkpoint = Checkpoint::create([
            'area_id' => $area->id,
            'checkpoint_name' => $name,
            'status' => 'active',
        ]);

        $schedule->checkpoints()->attach($checkpoint->id, [
            'sequence_number' => $index + 1,
        ]);

        $checkpoints[] = $checkpoint;
    }

    return [$schedule, $checkpoints];
}

function reportTestLog(
    User $guard,
    PatrolSchedule $schedule,
    Checkpoint $checkpoint,
    string $scannedAt
): PatrolLog {
    return PatrolLog::create([
        'patrol_schedule_id' => $schedule->id,
        'checkpoint_id' => $checkpoint->id,
        'user_id' => $guard->id,
        'scanned_at' => Carbon::parse($scannedAt),
        'photo_path' => 'patrol-photos/'.$checkpoint->id.'.jpg',
        'status' => 'on_time',
    ]);
}

test('admin can view patrol report page with checklist summary', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    $admin = reportTestUserWithRole('Admin');
    $guard = reportTestUserWithRole('Security Guard');
    $area = reportTestArea('RPT-01');
    $shift = reportTestShift('Pagi', '07:00:00', '15:00:00');

    [$schedule, $checkpoints] = reportTestSchedule($area, $shift, ['CP Pagi 1', 'CP Pagi 2']);
    reportTestLog($guard, $schedule, $checkpoints[0], '2026-11-19 09:00:00');

    $response = $this->actingAs($admin)
        ->get(route('reports.index'))
        ->assertOk()
        ->assertSee('Laporan Patroli &amp; Temuan', false)
        ->assertSee('Export Excel')
        ->assertSee('CP Pagi 1')
        ->assertSee($guard->name);

    $report = $response->viewData('report');

    expect($report['summary'])->toMatchArray([
        'expected' => 2,
        'scanned' => 1,
        'percentage' => 50.0,
        'incidents' => 0,
    ]);
});

test('report groups checkpoint percentages by shift and counts incidents', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    $admin = reportTestUserWithRole('Admin');
    $guard = reportTestUserWithRole('Security Guard');
    $area = reportTestArea('RPT-02');
    $pagi = reportTestShift('Pagi', '07:00:00', '15:00:00');
    $malam = reportTestShift('Malam', '23:00:00', '07:00:00');

    [$pagiSchedule, $pagiCheckpoints] = reportTestSchedule($area, $pagi, ['CP Pagi A', 'CP Pagi B']);
    [$malamSchedule, $malamCheckpoints] = reportTestSchedule(
        $area,
        $malam,
        ['CP Malam A', 'CP Malam B'],
        '20:00:00',
        '08:00:00'
    );

    reportTestLog($guard, $pagiSchedule, $pagiCheckpoints[0], '2026-11-19 09:00:00');
    reportTestLog($guard, $malamSchedule, $malamCheckpoints[0], '2026-11-19 21:00:00');

    Incident::create([
        'user_id' => $guard->id,
        'area_id' => $area->id,
        'title' => 'Lampu koridor mati',
        'category' => 'kerusakan',
        'description' => 'Lampu mati di koridor utama.',
        'priority' => 'medium',
        'status' => 'new',
        'reported_at' => Carbon::parse('2026-11-19 10:00:00'),
    ]);

    Incident::create([
        'user_id' => $guard->id,
        'area_id' => $area->id,
        'title' => 'Insiden di luar rentang',
        'category' => 'lainnya',
        'description' => 'Tidak boleh dihitung.',
        'priority' => 'low',
        'status' => 'new',
        'reported_at' => Carbon::parse('2026-11-18 10:00:00'),
    ]);

    $response = $this->actingAs($admin)
        ->get(route('reports.index', [
            'date_from' => '2026-11-19',
            'date_to' => '2026-11-19',
        ]))
        ->assertOk();

    $report = $response->viewData('report');

    expect($report['summary'])->toMatchArray([
        'expected' => 4,
        'scanned' => 2,
        'percentage' => 50.0,
        'incidents' => 1,
    ]);

    expect($report['shifts'])->toHaveCount(2)
        ->and($report['shifts'][0]['name'])->toBe('Pagi')
        ->and($report['shifts'][0]['percentage'])->toBe(50.0)
        ->and($report['shifts'][1]['name'])->toBe('Malam')
        ->and($report['shifts'][1]['percentage'])->toBe(50.0);

    expect($report['incidents_by_category'])->toBe([
        ['category' => 'Kerusakan', 'count' => 1],
    ]);
});

test('report can be filtered by shift and area', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    $admin = reportTestUserWithRole('Admin');
    $areaA = reportTestArea('RPT-A');
    $areaB = reportTestArea('RPT-B');
    $pagi = reportTestShift('Pagi', '07:00:00', '15:00:00');
    $malam = reportTestShift('Malam', '23:00:00', '07:00:00');

    reportTestSchedule($areaA, $pagi, ['CP A Pagi']);
    reportTestSchedule($areaB, $malam, ['CP B Malam'], '20:00:00', '08:00:00');

    $byShift = $this->actingAs($admin)
        ->get(route('reports.index', ['shift_id' => $malam->id]))
        ->assertOk();

    expect($byShift->viewData('report')['shifts'])
        ->toHaveCount(1)
        ->and($byShift->viewData('report')['shifts'][0]['name'])->toBe('Malam');

    $byArea = $this->actingAs($admin)
        ->get(route('reports.index', ['area_id' => $areaA->id]))
        ->assertOk();

    expect($byArea->viewData('report')['summary']['expected'])->toBe(1)
        ->and($byArea->viewData('report')['shifts'][0]['name'])->toBe('Pagi');
});

test('report rejects invalid date ranges', function () {
    $admin = reportTestUserWithRole('Admin');

    $this->actingAs($admin)
        ->get(route('reports.index', [
            'date_from' => '2026-11-19',
            'date_to' => '2026-11-18',
        ]))
        ->assertSessionHasErrors('date_to');

    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    $this->actingAs($admin)
        ->get(route('reports.index', [
            'date_from' => '2026-08-01',
            'date_to' => '2026-11-19',
        ]))
        ->assertSessionHasErrors('date_to');

    $this->actingAs($admin)
        ->get(route('reports.index', ['date_to' => '2026-11-20']))
        ->assertSessionHasErrors('date_to');
});

test('security guard is redirected away from patrol report', function () {
    $guard = reportTestUserWithRole('Security Guard');

    $this->actingAs($guard)
        ->get(route('reports.index'))
        ->assertRedirect(route('member.dashboard'));
});

test('report excel export contains native charts and correct layout', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    $admin = reportTestUserWithRole('Admin');
    $guard = reportTestUserWithRole('Security Guard');
    $area = reportTestArea('RPT-X');
    $shift = reportTestShift('Pagi', '07:00:00', '15:00:00');

    [$schedule, $checkpoints] = reportTestSchedule($area, $shift, ['CP Export 1', 'CP Export 2']);
    reportTestLog($guard, $schedule, $checkpoints[0], '2026-11-19 09:00:00');

    Incident::create([
        'user_id' => $guard->id,
        'area_id' => $area->id,
        'title' => 'Temuan export',
        'category' => 'kebocoran',
        'description' => 'Pipa bocor.',
        'priority' => 'high',
        'status' => 'new',
        'reported_at' => Carbon::parse('2026-11-19 10:00:00'),
    ]);

    $response = $this->actingAs($admin)
        ->get(route('reports.export', [
            'date_from' => '2026-11-18',
            'date_to' => '2026-11-19',
        ]))
        ->assertOk();

    $response->assertHeader(
        'content-type',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
    );

    $reader = new XlsxReader;
    $reader->setIncludeCharts(true);
    $spreadsheet = $reader->load($response->baseResponse->getFile()->getPathname());
    $summary = $spreadsheet->getSheetByName('Ringkasan');
    $daily = $spreadsheet->getSheetByName('Tren Harian');
    $incidentSheet = $spreadsheet->getSheetByName('Temuan');

    expect($summary)->not->toBeNull()
        ->and($daily)->not->toBeNull()
        ->and($spreadsheet->getSheetByName('Detail Scan'))->not->toBeNull()
        ->and($incidentSheet)->not->toBeNull();

    expect($summary->getCell('A5')->getValue())->toBe('RINGKASAN')
        ->and($summary->getCell('A8')->getValue())->toBe('REKAP PER SHIFT')
        ->and($summary->getCell('A10')->getValue())->toBe('Pagi')
        ->and($summary->getCell('B10')->getValue())->toBe(2)
        ->and($summary->getCell('C10')->getValue())->toBe(1)
        ->and($summary->getCell('F10')->getValue())->toEqual(50.0)
        ->and($summary->getCell('A11')->getValue())->toBe('TEMUAN PER KATEGORI')
        ->and($summary->getCell('A13')->getValue())->toBe('Kebocoran')
        ->and($summary->getCell('B13')->getValue())->toBe(1)
        ->and($summary->getCell('A14')->getValue())->toBe('Total Temuan')
        ->and($summary->getCell('B14')->getValue())->toBe(1);

    $merges = array_keys($summary->getMergeCells());

    expect($merges)->toContain('A5:F5')
        ->toContain('A8:F8')
        ->toContain('A11:F11')
        ->not->toContain('A10:F10');

    expect($summary->getChartCollection())->toHaveCount(2)
        ->and($daily->getChartCollection())->toHaveCount(1);

    expect($incidentSheet->getCell('D1')->getValue())->toBe('Kategori')
        ->and($incidentSheet->getCell('E1')->getValue())->toBe('Pelapor')
        ->and($incidentSheet->getCell('F1')->getValue())->toBe('Area')
        ->and($incidentSheet->getCell('G1')->getValue())->toBe('Deskripsi')
        ->and($incidentSheet->getCell('H1')->getValue())->toBeNull();

    expect($daily->getCell('A2')->getValue())->toBe('18/11/2026')
        ->and($daily->getCell('B2')->getValue())->toEqual(0)
        ->and($daily->getCell('C2')->getValue())->toEqual(0)
        ->and($daily->getCell('F2')->getValue())->toEqual(0)
        ->and($daily->getCell('A3')->getValue())->toBe('19/11/2026')
        ->and($daily->getCell('B3')->getValue())->toBe(2)
        ->and($daily->getCell('C3')->getValue())->toBe(1)
        ->and($daily->getCell('F3')->getValue())->toEqual(50.0)
        ->and($daily->getCell('G3')->getValue())->toBe(1);
});
