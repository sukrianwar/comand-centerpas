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
use Illuminate\Support\Facades\Cache;

function dashboardUserWithRole(string $roleName): User
{
    $role = Role::firstOrCreate(
        ['role_name' => $roleName],
        ['description' => $roleName]
    );

    return User::factory()->create(['role_id' => $role->id]);
}

function dashboardArea(): Area
{
    return Area::create([
        'area_name' => 'Gedung Utama',
        'area_code' => 'GDG-01',
    ]);
}

function dashboardCheckpoint(Area $area, string $name): Checkpoint
{
    return Checkpoint::create([
        'area_id' => $area->id,
        'checkpoint_name' => $name,
        'status' => 'active',
    ]);
}

function dashboardSchedule(
    Area $area,
    string $name,
    string $start,
    string $end,
    string $status,
    array $checkpointIds,
    ?int $shiftId = null
): PatrolSchedule {
    $schedule = PatrolSchedule::create([
        'schedule_name' => $name,
        'area_id' => $area->id,
        'shift_id' => $shiftId,
        'round_number' => 1,
        'start_time' => $start,
        'end_time' => $end,
        'status' => $status,
    ]);

    foreach ($checkpointIds as $index => $checkpointId) {
        $schedule->checkpoints()->attach($checkpointId, [
            'sequence_number' => $index + 1,
        ]);
    }

    return $schedule;
}

function dashboardScan(
    PatrolSchedule $schedule,
    Checkpoint $checkpoint,
    User $user,
    Carbon $at,
    string $status = 'on_time'
): void {
    PatrolLog::create([
        'patrol_schedule_id' => $schedule->id,
        'checkpoint_id' => $checkpoint->id,
        'user_id' => $user->id,
        'scanned_at' => $at,
        'photo_path' => 'patrol-photos/test.jpg',
        'status' => $status,
    ]);
}

test('dashboard shows patrol status chart with sudah, menunggu and terlewatkan counts', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    $admin = dashboardUserWithRole('Admin');
    $guard = dashboardUserWithRole('Security Guard');
    $area = dashboardArea();

    $cp1 = dashboardCheckpoint($area, 'CP 1');
    $cp2 = dashboardCheckpoint($area, 'CP 2');
    $cp3 = dashboardCheckpoint($area, 'CP 3');
    $cp4 = dashboardCheckpoint($area, 'CP 4');
    $cp5 = dashboardCheckpoint($area, 'CP 5');
    $cp6 = dashboardCheckpoint($area, 'CP 6');
    $cp7 = dashboardCheckpoint($area, 'CP 7');
    $cp8 = dashboardCheckpoint($area, 'CP 8');

    // Jadwal yang waktunya sudah lewat: 1 discan, 1 terlewat.
    $ended = dashboardSchedule($area, 'Rute Selesai', '08:00:00', '10:00:00', 'scheduled', [$cp1->id, $cp2->id]);
    dashboardScan($ended, $cp1, $guard, Carbon::parse('2026-11-19 09:00:00'));

    // Jadwal yang belum dimulai: semua masih menunggu.
    dashboardSchedule($area, 'Rute Siang', '13:00:00', '15:00:00', 'scheduled', [$cp3->id, $cp4->id]);

    // Jadwal berstatus completed tanpa scan: seluruh checkpoint terlewat.
    dashboardSchedule($area, 'Rute Completed', '07:00:00', '09:00:00', 'completed', [$cp5->id, $cp6->id]);

    // Jadwal ongoing: 1 discan, 1 masih menunggu.
    $ongoing = dashboardSchedule($area, 'Rute Ongoing', '11:00:00', '13:00:00', 'ongoing', [$cp7->id, $cp8->id]);
    dashboardScan($ongoing, $cp7, $guard, now());

    $response = $this->actingAs($admin)->get('/dashboard');

    $response->assertOk()->assertSee('Status Patroli Hari Ini');

    expect($response->viewData('patrolStatus'))->toMatchArray([
        'sudah' => 2,
        'menunggu' => 3,
        'terlewatkan' => 3,
    ]);
});

test('dashboard shows empty patrol status when there are no checkpoints', function () {
    $admin = dashboardUserWithRole('Admin');

    $response = $this->actingAs($admin)->get('/dashboard');

    $response->assertOk()
        ->assertSee('Status Patroli Hari Ini')
        ->assertSee('Belum ada checkpoint pada jadwal hari ini')
        ->assertSee('Monitoring Status Patroli')
        ->assertSee('Belum ada data patroli pada rentang ini')
        ->assertSee('Tidak ada insiden hari ini');

    expect($response->viewData('patrolStatus'))->toMatchArray([
        'sudah' => 0,
        'menunggu' => 0,
        'terlewatkan' => 0,
    ]);

    expect($response->viewData('weeklyPatrol')['summary'])->toMatchArray([
        'selesai' => 0,
        'menunggu' => 0,
        'terlewat' => 0,
        'insiden' => 0,
    ]);
});

test('dashboard stat cards expose matching modal lists', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    $admin = dashboardUserWithRole('Admin');
    $guard = dashboardUserWithRole('Security Guard');
    $area = dashboardArea();

    $shift = Shift::create([
        'shift_name' => 'Pagi',
        'start_time' => '07:00:00',
        'end_time' => '15:00:00',
        'status' => 'active',
    ]);

    $cp1 = dashboardCheckpoint($area, 'CP 1');
    $cp2 = dashboardCheckpoint($area, 'CP 2');
    $cp3 = dashboardCheckpoint($area, 'CP 3');
    $cp4 = dashboardCheckpoint($area, 'CP 4');
    $cp5 = dashboardCheckpoint($area, 'CP 5');
    $cp6 = dashboardCheckpoint($area, 'CP 6');

    $ended = dashboardSchedule($area, 'Rute Selesai', '08:00:00', '10:00:00', 'scheduled', [$cp1->id, $cp2->id], $shift->id);
    dashboardScan($ended, $cp1, $guard, Carbon::parse('2026-11-19 09:00:00'));

    $extraRoute = dashboardSchedule($area, 'Rute Tambahan', '08:00:00', '10:00:00', 'scheduled', [$cp6->id], $shift->id);
    dashboardScan($extraRoute, $cp6, $guard, Carbon::parse('2026-11-19 09:30:00'));

    dashboardSchedule($area, 'Rute Siang', '13:00:00', '15:00:00', 'scheduled', [$cp5->id], $shift->id);

    $ongoing = dashboardSchedule($area, 'Rute Ongoing', '11:00:00', '13:00:00', 'ongoing', [$cp3->id, $cp4->id], $shift->id);
    dashboardScan($ongoing, $cp3, $guard, now());

    $response = $this->actingAs($admin)->get('/dashboard')->assertOk()
        ->assertSee('belum discan')
        ->assertSee('Checkpoint Menunggu');

    $data = $response->viewData('cardModalData');

    expect($response->viewData('totalRoutes'))->toBe(count($data['routes']['items']))
        ->and($response->viewData('completedOnTime'))->toBe(count($data['completed']['items']))
        ->and($response->viewData('waitingCheckpoints'))->toBe(count($data['waiting']['items']))
        ->and($response->viewData('missedCheckpoints'))->toBe(count($data['missed']['items']));

    $routeTitles = collect($data['routes']['items'])->pluck('title');
    expect($routeTitles)->toContain('Rute Selesai', 'Rute Tambahan', 'Rute Siang', 'Rute Ongoing');

    $completedTitles = collect($data['completed']['items'])->pluck('title');
    expect($completedTitles)->toContain('CP 1', 'CP 3', 'CP 6');

    $completedCp1 = collect($data['completed']['items'])->firstWhere('title', 'CP 1');
    expect($completedCp1['subtitle'])
        ->toContain($guard->name)
        ->toContain($area->area_name)
        ->toContain('Shift Pagi')
        ->toContain('Putaran 1')
        ->not->toContain('Rute Selesai');
    expect($completedCp1['meta'])->toContain('Scan')->toContain('WIB');

    $waitingTitles = collect($data['waiting']['items'])->pluck('title');
    expect($data['waiting']['items'])->toHaveCount(2)
        ->and($waitingTitles)->toContain('CP 4', 'CP 5')->not->toContain('CP 2');
    expect(collect($data['waiting']['items'])->pluck('badge')->unique()->all())->toBe(['Menunggu']);
    expect(collect($data['waiting']['items'])->firstWhere('title', 'CP 5')['subtitle'])
        ->toContain($area->area_name)
        ->toContain('Shift Pagi')
        ->toContain('Putaran 1')
        ->not->toContain('Rute Siang');

    expect($data['missed']['items'])->toHaveCount(1);
    expect($data['missed']['items'][0])->toMatchArray([
        'title' => 'CP 2',
        'badge' => 'Terlewat',
    ]);
    expect($data['missed']['items'][0]['subtitle'])
        ->toContain($area->area_name)
        ->toContain('Shift Pagi')
        ->toContain('Putaran 1')
        ->not->toContain('Rute Selesai');

    foreach (['routes', 'completed', 'waiting', 'missed'] as $key) {
        expect($data[$key])->toHaveKeys(['title', 'description', 'empty', 'items']);
        foreach ($data[$key]['items'] as $item) {
            expect($item)->toHaveKeys(['title', 'subtitle', 'meta', 'badge', 'badge_class']);
        }
    }
});

test('dashboard stat card modal lists are empty when there is no data', function () {
    $admin = dashboardUserWithRole('Admin');

    $response = $this->actingAs($admin)->get('/dashboard')->assertOk();

    $data = $response->viewData('cardModalData');

    expect($data)->toHaveKeys(['routes', 'completed', 'waiting', 'missed'])
        ->and($data['routes']['items'])->toBe([])
        ->and($data['completed']['items'])->toBe([])
        ->and($data['waiting']['items'])->toBe([])
        ->and($data['missed']['items'])->toBe([]);
});

test('dashboard exposes weekly patrol status and incident data', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-13 08:00:00'));

    $admin = dashboardUserWithRole('Admin');
    $guard = dashboardUserWithRole('Security Guard');
    $area = dashboardArea();

    $cp1 = dashboardCheckpoint($area, 'CP 1');
    $cp2 = dashboardCheckpoint($area, 'CP 2');
    $cp3 = dashboardCheckpoint($area, 'CP 3');

    $schedule = dashboardSchedule($area, 'Rute Pagi', '08:00:00', '10:00:00', 'scheduled', [
        $cp1->id,
        $cp2->id,
        $cp3->id,
    ]);

    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    dashboardScan($schedule, $cp1, $guard, Carbon::parse('2026-11-18 09:00:00'));
    dashboardScan($schedule, $cp2, $guard, Carbon::parse('2026-11-18 09:30:00'));

    Incident::create([
        'user_id' => $guard->id,
        'area_id' => $area->id,
        'title' => 'Lampu koridor mati',
        'category' => 'kerusakan',
        'priority' => 'high',
        'status' => 'new',
        'reported_at' => Carbon::parse('2026-11-18 10:15:00'),
    ]);

    Incident::create([
        'user_id' => $guard->id,
        'area_id' => $area->id,
        'title' => 'Pintu darurat terbuka',
        'category' => 'lainnya',
        'priority' => 'low',
        'status' => 'closed',
        'reported_at' => Carbon::parse('2026-11-18 18:00:00'),
    ]);

    Incident::create([
        'user_id' => $guard->id,
        'area_id' => $area->id,
        'title' => 'Percikan api',
        'category' => 'kebakaran',
        'priority' => 'critical',
        'status' => 'new',
        'reported_at' => Carbon::parse('2026-11-19 01:00:00'),
    ]);

    $response = $this->actingAs($admin)->get('/dashboard')->assertOk()
        ->assertSee('Monitoring Status Patroli')
        ->assertSee('7 Hari');

    $weekly = $response->viewData('weeklyPatrol');
    $days = collect($weekly['days']);

    expect($days)->toHaveCount(7)
        ->and($days->first()['date'])->toBe('2026-11-13')
        ->and($days->last()['date'])->toBe('2026-11-19')
        ->and($weekly['summary']['insiden'])->toBe(3);

    expect($days->firstWhere('date', '2026-11-18'))->toMatchArray([
        'selesai' => 2,
        'menunggu' => 0,
        'terlewat' => 1,
        'insiden' => 2,
        'total' => 3,
    ]);

    expect($days->firstWhere('date', '2026-11-19'))->toMatchArray([
        'selesai' => 0,
        'menunggu' => 0,
        'terlewat' => 3,
        'insiden' => 1,
        'total' => 3,
    ]);
});

test('weekly patrol status uses operational date for overnight shifts', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-13 12:00:00'));

    $admin = dashboardUserWithRole('Admin');
    $guard = dashboardUserWithRole('Security Guard');
    $area = dashboardArea();

    $cp1 = dashboardCheckpoint($area, 'CP Malam 1');
    $cp2 = dashboardCheckpoint($area, 'CP Malam 2');

    $schedule = dashboardSchedule($area, 'Rute Malam', '20:00:00', '08:00:00', 'scheduled', [
        $cp1->id,
        $cp2->id,
    ]);

    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    dashboardScan($schedule, $cp1, $guard, Carbon::parse('2026-11-19 02:00:00'));

    $response = $this->actingAs($admin)->get('/dashboard')->assertOk();
    $days = collect($response->viewData('weeklyPatrol')['days']);

    expect($days->firstWhere('date', '2026-11-18'))->toMatchArray([
        'selesai' => 1,
        'menunggu' => 0,
        'terlewat' => 1,
    ]);

    expect($days->firstWhere('date', '2026-11-19'))->toMatchArray([
        'selesai' => 0,
        'menunggu' => 2,
        'terlewat' => 0,
        'total' => 2,
    ]);
});

test('weekly patrol status does not mark unended schedules as missed today', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    $admin = dashboardUserWithRole('Admin');
    $area = dashboardArea();

    $cp1 = dashboardCheckpoint($area, 'CP Siang');
    $cp2 = dashboardCheckpoint($area, 'CP Sore');

    dashboardSchedule($area, 'Rute Siang', '13:00:00', '15:00:00', 'scheduled', [
        $cp1->id,
        $cp2->id,
    ]);

    $response = $this->actingAs($admin)->get('/dashboard')->assertOk();
    $days = collect($response->viewData('weeklyPatrol')['days']);

    expect($days->firstWhere('date', '2026-11-19'))->toMatchArray([
        'selesai' => 0,
        'menunggu' => 2,
        'terlewat' => 0,
        'total' => 2,
    ]);
});

test('dashboard incident feed only shows the three latest incidents from today', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    $admin = dashboardUserWithRole('Admin');
    $guard = dashboardUserWithRole('Security Guard');
    $area = dashboardArea();

    foreach (['08:00', '09:00', '10:00', '11:00'] as $time) {
        Incident::create([
            'user_id' => $guard->id,
            'area_id' => $area->id,
            'title' => 'Insiden Hari Ini '.$time,
            'category' => 'lainnya',
            'priority' => 'medium',
            'status' => 'new',
            'reported_at' => Carbon::parse('2026-11-19 '.$time.':00'),
        ]);
    }

    Incident::create([
        'user_id' => $guard->id,
        'area_id' => $area->id,
        'title' => 'Insiden Kemarin',
        'category' => 'lainnya',
        'priority' => 'medium',
        'status' => 'new',
        'reported_at' => Carbon::parse('2026-11-18 23:00:00'),
    ]);

    $response = $this->actingAs($admin)->get('/dashboard')->assertOk();

    $recent = $response->viewData('recentIncidents');

    expect($recent)->toHaveCount(3)
        ->and($recent->pluck('title')->all())->toBe([
            'Insiden Hari Ini 11:00',
            'Insiden Hari Ini 10:00',
            'Insiden Hari Ini 09:00',
        ])
        ->and($recent->every(fn (Incident $incident) => $incident->reported_at->isSameDay(now())))->toBeTrue();

    $response->assertSee('Lihat Semua')
        ->assertSee(route('incidents.index', ['date' => '2026-11-19']), false)
        ->assertDontSee('Insiden Kemarin');
});

test('dashboard limits recent patrol logs to five', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    $admin = dashboardUserWithRole('Admin');
    $guard = dashboardUserWithRole('Security Guard');
    $area = dashboardArea();

    $checkpoints = [];
    for ($index = 1; $index <= 6; $index++) {
        $checkpoints[] = dashboardCheckpoint($area, 'CP Log '.$index);
    }

    $schedule = dashboardSchedule($area, 'Rute Log', '08:00:00', '10:00:00', 'completed', collect($checkpoints)->pluck('id')->all());

    foreach ($checkpoints as $index => $checkpoint) {
        dashboardScan(
            $schedule,
            $checkpoint,
            $guard,
            Carbon::parse('2026-11-19 09:0'.($index + 1).':00')
        );
    }

    $response = $this->actingAs($admin)->get('/dashboard')->assertOk();

    expect($response->getContent())->toMatch(
        '/<a href="'.preg_quote(route('patrol-history.index'), '/').'"[^>]*>\s*Lihat Semua/s'
    );

    $logs = $response->viewData('recentLogs');

    expect($logs)->toHaveCount(5)
        ->and($logs->first()->checkpoint->checkpoint_name)->toBe('CP Log 6');
});

test('missed checkpoints endpoint filters by operational date', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-13 08:00:00'));

    $admin = dashboardUserWithRole('Admin');
    $guard = dashboardUserWithRole('Security Guard');
    $area = dashboardArea();

    $cp1 = dashboardCheckpoint($area, 'CP Filter 1');
    $cp2 = dashboardCheckpoint($area, 'CP Filter 2');
    $cp3 = dashboardCheckpoint($area, 'CP Filter 3');

    $schedule = dashboardSchedule($area, 'Rute Filter', '08:00:00', '10:00:00', 'scheduled', [
        $cp1->id,
        $cp2->id,
        $cp3->id,
    ]);

    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    dashboardScan($schedule, $cp1, $guard, Carbon::parse('2026-11-18 09:00:00'));
    dashboardScan($schedule, $cp2, $guard, Carbon::parse('2026-11-18 09:30:00'));

    $response = $this->actingAs($admin)->getJson(
        route('dashboard.missed-checkpoints', ['date' => '2026-11-18'])
    )->assertOk();

    $response->assertJsonPath('date', '2026-11-18')
        ->assertJsonPath('count', 1)
        ->assertJsonPath('items.0.title', 'CP Filter 3')
        ->assertJsonPath('items.0.badge', 'Terlewat')
        ->assertJsonPath('items.0.meta', 'Batas 10:00 WIB');

    $this->actingAs($admin)
        ->getJson(route('dashboard.missed-checkpoints', ['date' => '2026-11-19']))
        ->assertOk()
        ->assertJsonPath('count', 3);
});

test('missed checkpoints endpoint skips unended schedules and rejects future dates', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    $admin = dashboardUserWithRole('Admin');
    $area = dashboardArea();

    $cp1 = dashboardCheckpoint($area, 'CP Siang 1');
    $cp2 = dashboardCheckpoint($area, 'CP Siang 2');

    dashboardSchedule($area, 'Rute Siang Filter', '13:00:00', '15:00:00', 'scheduled', [
        $cp1->id,
        $cp2->id,
    ]);

    $this->actingAs($admin)
        ->getJson(route('dashboard.missed-checkpoints', ['date' => '2026-11-19']))
        ->assertOk()
        ->assertJsonPath('count', 0)
        ->assertJsonPath('items', []);

    $this->actingAs($admin)
        ->getJson(route('dashboard.missed-checkpoints', ['date' => '2026-11-20']))
        ->assertUnprocessable();

    $this->actingAs($admin)
        ->getJson(route('dashboard.missed-checkpoints', ['date' => '19-11-2026']))
        ->assertUnprocessable();
});

test('missed checkpoints endpoint uses operational date for overnight shifts', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-13 12:00:00'));

    $admin = dashboardUserWithRole('Admin');
    $guard = dashboardUserWithRole('Security Guard');
    $area = dashboardArea();

    $cp1 = dashboardCheckpoint($area, 'CP Malam Filter 1');
    $cp2 = dashboardCheckpoint($area, 'CP Malam Filter 2');

    $schedule = dashboardSchedule($area, 'Rute Malam Filter', '20:00:00', '08:00:00', 'scheduled', [
        $cp1->id,
        $cp2->id,
    ]);

    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    dashboardScan($schedule, $cp1, $guard, Carbon::parse('2026-11-19 02:00:00'));

    $this->actingAs($admin)
        ->getJson(route('dashboard.missed-checkpoints', ['date' => '2026-11-18']))
        ->assertOk()
        ->assertJsonPath('count', 1)
        ->assertJsonPath('items.0.title', 'CP Malam Filter 2');

    $this->actingAs($admin)
        ->getJson(route('dashboard.missed-checkpoints', ['date' => '2026-11-19']))
        ->assertOk()
        ->assertJsonPath('count', 0);
});

test('dashboard missed modal exposes date filter controls', function () {
    $admin = dashboardUserWithRole('Admin');

    $this->actingAs($admin)->get('/dashboard')
        ->assertOk()
        ->assertSee('Tanggal operasional')
        ->assertSee('missed-checkpoints')
        ->assertSee('openMissed()', false);
});

test('chart range preset 14 dan 30 hari memakai jumlah hari yang dipilih', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    $admin = dashboardUserWithRole('Admin');

    $fourteen = $this->actingAs($admin)->get('/dashboard?chart_range=14')->assertOk();
    $days14 = collect($fourteen->viewData('weeklyPatrol')['days']);

    expect($days14)->toHaveCount(14)
        ->and($days14->first()['date'])->toBe('2026-11-06')
        ->and($days14->last()['date'])->toBe('2026-11-19')
        ->and($fourteen->viewData('weeklyPatrol')['range_key'])->toBe('14');

    $thirty = $this->actingAs($admin)->get('/dashboard?chart_range=30')->assertOk();
    $days30 = collect($thirty->viewData('weeklyPatrol')['days']);

    expect($days30)->toHaveCount(30)
        ->and($days30->first()['date'])->toBe('2026-10-21')
        ->and($days30->last()['date'])->toBe('2026-11-19')
        ->and($thirty->viewData('weeklyPatrol')['range_key'])->toBe('30');
});

test('chart range kustom memakai tanggal dari dan sampai pilihan user', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    $admin = dashboardUserWithRole('Admin');

    $response = $this->actingAs($admin)
        ->get('/dashboard?chart_range=custom&chart_from=2026-11-10&chart_to=2026-11-15')
        ->assertOk();

    $weekly = $response->viewData('weeklyPatrol');
    $days = collect($weekly['days']);

    expect($days)->toHaveCount(6)
        ->and($days->first()['date'])->toBe('2026-11-10')
        ->and($days->last()['date'])->toBe('2026-11-15')
        ->and($weekly['range_key'])->toBe('custom');
});

test('chart range kustom divalidasi tanggal, urutan, batas 90 hari, dan tanggal masa depan', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    $admin = dashboardUserWithRole('Admin');

    $this->actingAs($admin)
        ->get('/dashboard?chart_range=custom')
        ->assertSessionHasErrors(['chart_from', 'chart_to']);

    $this->actingAs($admin)
        ->get('/dashboard?chart_range=custom&chart_from=2026-11-15&chart_to=2026-11-10')
        ->assertSessionHasErrors('chart_to');

    $this->actingAs($admin)
        ->get('/dashboard?chart_range=custom&chart_from=2026-08-01&chart_to=2026-11-19')
        ->assertSessionHasErrors('chart_to');

    $this->actingAs($admin)
        ->get('/dashboard?chart_range=custom&chart_from=2026-11-01&chart_to=2026-12-01')
        ->assertSessionHasErrors('chart_to');
});

test('dashboard snapshot endpoint returns live polling payload', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    $admin = dashboardUserWithRole('Admin');
    $guard = dashboardUserWithRole('Security Guard');
    $area = dashboardArea();
    $checkpoint = dashboardCheckpoint($area, 'CP Snapshot');
    $schedule = dashboardSchedule($area, 'Rute Snapshot', '08:00:00', '10:00:00', 'scheduled', [$checkpoint->id]);

    dashboardScan($schedule, $checkpoint, $guard, Carbon::parse('2026-11-19 09:00:00'));

    Incident::create([
        'user_id' => $guard->id,
        'area_id' => $area->id,
        'title' => 'Insiden Snapshot',
        'category' => 'lainnya',
        'description' => 'Temuan saat patroli.',
        'priority' => 'high',
        'status' => 'new',
        'reported_at' => Carbon::parse('2026-11-19 10:00:00'),
    ]);

    $response = $this->actingAs($admin)
        ->getJson(route('dashboard.snapshot'))
        ->assertOk()
        ->assertJsonPath('stats.total_routes', 1)
        ->assertJsonPath('stats.completed_on_time', 1)
        ->assertJsonPath('stats.waiting_checkpoints', 0)
        ->assertJsonPath('stats.missed_checkpoints', 0)
        ->assertJsonPath('stats.incidents_today', 1)
        ->assertJsonPath('patrol_status.sudah', 1)
        ->assertJsonPath('recent_logs.0.checkpoint_name', 'CP Snapshot')
        ->assertJsonPath('recent_logs.0.user_name', $guard->name)
        ->assertJsonPath('recent_incidents.0.title', 'Insiden Snapshot')
        ->assertJsonPath('weekly.range_key', '7')
        ->assertJsonPath('weekly.day_count', 7)
        ->assertJsonPath('poll_interval', 30);

    expect($response->json('version'))->toBeString()->not->toBeEmpty()
        ->and($response->json('cards'))->toHaveKeys(['routes', 'completed', 'waiting', 'missed'])
        ->and($response->json('weekly.days'))->toHaveCount(7)
        ->and($response->json('today'))->toBe('2026-11-19');
});

test('dashboard snapshot endpoint respects chart range and validates custom range', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    $admin = dashboardUserWithRole('Admin');

    $this->actingAs($admin)
        ->getJson(route('dashboard.snapshot', ['chart_range' => 14]))
        ->assertOk()
        ->assertJsonPath('weekly.range_key', '14')
        ->assertJsonPath('weekly.day_count', 14);

    $this->actingAs($admin)
        ->getJson(route('dashboard.snapshot', [
            'chart_range' => 'custom',
            'chart_from' => '2026-11-10',
            'chart_to' => '2026-11-15',
        ]))
        ->assertOk()
        ->assertJsonPath('weekly.range_key', 'custom')
        ->assertJsonCount(6, 'weekly.days');

    $this->actingAs($admin)
        ->getJson(route('dashboard.snapshot', ['chart_range' => 'custom']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['chart_from', 'chart_to']);
});

test('dashboard snapshot endpoint requires command center access', function () {
    $guard = dashboardUserWithRole('Security Guard');

    $this->get(route('dashboard.snapshot'))
        ->assertRedirect(route('login'));

    $this->actingAs($guard)
        ->get(route('dashboard.snapshot'))
        ->assertRedirect(route('member.dashboard'));
});

test('dashboard snapshot is cached until ttl expires', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));
    config(['dashboard.cache_ttl' => 60]);
    Cache::flush();

    $admin = dashboardUserWithRole('Admin');
    $guard = dashboardUserWithRole('Security Guard');
    $area = dashboardArea();

    $first = $this->actingAs($admin)
        ->getJson(route('dashboard.snapshot'))
        ->assertOk()
        ->assertJsonPath('stats.incidents_today', 0);

    Incident::create([
        'user_id' => $guard->id,
        'area_id' => $area->id,
        'title' => 'Insiden Setelah Cache',
        'category' => 'lainnya',
        'priority' => 'medium',
        'status' => 'new',
        'reported_at' => Carbon::parse('2026-11-19 12:00:00'),
    ]);

    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:02'));

    $second = $this->actingAs($admin)
        ->getJson(route('dashboard.snapshot'))
        ->assertOk()
        ->assertJsonPath('stats.incidents_today', 0);

    expect($second->json('version'))->toBe($first->json('version'));

    Cache::flush();
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:05'));

    $third = $this->actingAs($admin)
        ->getJson(route('dashboard.snapshot'))
        ->assertOk()
        ->assertJsonPath('stats.incidents_today', 1);

    expect($third->json('version'))->not->toBe($first->json('version'));
});

test('dashboard view exposes initial live snapshot for polling', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    $admin = dashboardUserWithRole('Admin');

    $response = $this->actingAs($admin)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('dashboardLive', false);

    $live = $response->viewData('liveSnapshot');

    expect($live['poll_interval'])->toBe(30)
        ->and($live['today'])->toBe('2026-11-19')
        ->and($live['stats'])->toHaveKeys([
            'active_guards',
            'total_routes',
            'completed_on_time',
            'completion_percentage',
            'waiting_checkpoints',
            'missed_checkpoints',
            'incidents_today',
        ])
        ->and($live['weekly']['days'])->toHaveCount(7);
});

test('dashboard chart section stays inside the live polling root', function () {
    $admin = dashboardUserWithRole('Admin');

    $html = $this->actingAs($admin)->get('/dashboard')->assertOk()->getContent();

    $dom = new DOMDocument;
    @$dom->loadHTML($html);
    $xpath = new DOMXPath($dom);

    $roots = $xpath->query('//*[starts-with(@x-data, "dashboardLive(")]');

    expect($roots->length)->toBe(1)
        ->and($xpath->query('.//*[@id="monitoring-patroli"]', $roots->item(0))->length)->toBe(1)
        ->and($xpath->query('.//*[@x-html="chartSvg"]', $roots->item(0))->length)->toBe(1);
});
