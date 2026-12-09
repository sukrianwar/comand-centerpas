<?php

use App\Models\Area;
use App\Models\Checkpoint;
use App\Models\PatrolSchedule;
use App\Models\Role;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function scheduleDayUser(string $roleName): User
{
    $role = Role::firstOrCreate(
        ['role_name' => $roleName],
        ['description' => $roleName]
    );

    return User::factory()->create(['role_id' => $role->id]);
}

function scheduleDayArea(): Area
{
    return Area::create([
        'area_name' => 'Area Hari',
        'area_code' => 'DAY-'.uniqid(),
        'patrol_type' => 'indoor',
    ]);
}

function scheduleDayShift(): Shift
{
    return Shift::create([
        'shift_name' => 'Pagi',
        'shift_code' => 'SFT-'.uniqid(),
        'start_time' => '07:00:00',
        'end_time' => '15:00:00',
        'status' => 'active',
    ]);
}

function scheduleDayCheckpoint(Area $area, string $name): Checkpoint
{
    return Checkpoint::create([
        'area_id' => $area->id,
        'checkpoint_name' => $name,
        'status' => 'active',
    ]);
}

function scheduleDayPayload(Area $area, Shift $shift, array $checkpoints, string $repeatType, array $days = []): array
{
    return [
        'schedule_name' => 'Jadwal Uji Patroli',
        'area_ids' => [$area->id],
        'shift_id' => $shift->id,
        'round_number' => 1,
        'repeat_type' => $repeatType,
        'days' => $days,
        'start_time' => '08:00',
        'end_time' => '16:00',
        'status' => 'scheduled',
        'checkpoints' => $checkpoints,
    ];
}

function scheduleDayPhotos(int $count = 3): array
{
    return array_map(
        fn (int $index) => UploadedFile::fake()->image("schedule-day-{$index}.png"),
        range(1, $count)
    );
}

test('schedule can run every day or only on selected weekdays', function () {
    $admin = scheduleDayUser('Admin');
    $area = scheduleDayArea();
    $shift = scheduleDayShift();
    $cp1 = scheduleDayCheckpoint($area, 'CP Hari 1');
    $cp2 = scheduleDayCheckpoint($area, 'CP Hari 2');

    $this->actingAs($admin)->post(route('patrol-schedules.store'), scheduleDayPayload(
        $area,
        $shift,
        [$cp1->id, $cp2->id],
        'daily'
    ))->assertRedirect(route('patrol-schedules.index'));

    $daily = PatrolSchedule::orderByDesc('id')->firstOrFail();
    expect($daily->days()->count())->toBe(0)
        ->and($daily->days_label)->toBe('Setiap hari');

    $this->actingAs($admin)->post(route('patrol-schedules.store'), scheduleDayPayload(
        $area,
        $shift,
        [$cp1->id, $cp2->id],
        'custom',
        [1, 3, 5]
    ))->assertRedirect(route('patrol-schedules.index'));

    $custom = PatrolSchedule::orderByDesc('id')->firstOrFail();
    expect($custom->days()->pluck('day_of_week')->all())->toBe([1, 3, 5])
        ->and($custom->days_label)->toContain('Senin')
        ->toContain('Rabu')
        ->toContain('Jumat');
});

test('custom schedule requires at least one valid day', function () {
    $admin = scheduleDayUser('Admin');
    $area = scheduleDayArea();
    $shift = scheduleDayShift();
    $checkpoint = scheduleDayCheckpoint($area, 'CP Validasi');

    $this->actingAs($admin)->post(route('patrol-schedules.store'), scheduleDayPayload(
        $area,
        $shift,
        [$checkpoint->id],
        'custom',
        []
    ))->assertSessionHasErrors('days');

    $this->actingAs($admin)->post(route('patrol-schedules.store'), scheduleDayPayload(
        $area,
        $shift,
        [$checkpoint->id],
        'custom',
        [1, 8]
    ))->assertSessionHasErrors('days.1');
});

test('active schedules follow the selected weekday', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-16 12:00:00'));

    $area = scheduleDayArea();
    $shift = scheduleDayShift();

    $monday = PatrolSchedule::create([
        'schedule_name' => 'Senin',
        'area_id' => $area->id,
        'shift_id' => $shift->id,
        'round_number' => 1,
        'start_time' => '08:00:00',
        'end_time' => '16:00:00',
        'status' => 'scheduled',
    ]);
    $monday->days()->create(['day_of_week' => 1]);

    $wednesday = PatrolSchedule::create([
        'schedule_name' => 'Rabu',
        'area_id' => $area->id,
        'shift_id' => $shift->id,
        'round_number' => 1,
        'start_time' => '08:00:00',
        'end_time' => '16:00:00',
        'status' => 'scheduled',
    ]);
    $wednesday->days()->create(['day_of_week' => 3]);

    $everyDay = PatrolSchedule::create([
        'schedule_name' => 'Setiap Hari',
        'area_id' => $area->id,
        'shift_id' => $shift->id,
        'round_number' => 1,
        'start_time' => '08:00:00',
        'end_time' => '16:00:00',
        'status' => 'scheduled',
    ]);

    $ids = PatrolSchedule::activeNow()->pluck('id')->all();

    expect($ids)->toContain($monday->id, $everyDay->id)
        ->not->toContain($wednesday->id);
});

test('member cannot scan a schedule on an unselected day', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-16 12:00:00'));
    Storage::fake('local');

    $guard = scheduleDayUser('Security Guard');
    $area = scheduleDayArea();
    $shift = scheduleDayShift();
    $checkpoint = scheduleDayCheckpoint($area, 'CP Salah Hari');
    $schedule = PatrolSchedule::create([
        'schedule_name' => 'Rabu Saja',
        'area_id' => $area->id,
        'shift_id' => $shift->id,
        'round_number' => 1,
        'start_time' => '08:00:00',
        'end_time' => '16:00:00',
        'status' => 'ongoing',
    ]);
    $schedule->days()->create(['day_of_week' => 3]);
    $schedule->checkpoints()->attach($checkpoint->id, ['sequence_number' => 1]);

    $this->actingAs($guard)->post(route('member.patrol.scan'), [
        'patrol_schedule_id' => $schedule->id,
        'checkpoint_id' => $checkpoint->id,
        'photos' => scheduleDayPhotos(),
    ])->assertStatus(422)
        ->assertJsonPath('message', 'Jadwal patroli ini tidak dijadwalkan pada tanggal scan.');
});

test('dashboard and report only include schedules for the selected day', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-16 12:00:00'));

    $admin = scheduleDayUser('Admin');
    $area = scheduleDayArea();
    $shift = scheduleDayShift();
    $checkpoint = scheduleDayCheckpoint($area, 'CP Laporan Hari');

    $wednesday = PatrolSchedule::create([
        'schedule_name' => 'Rabu Laporan',
        'area_id' => $area->id,
        'shift_id' => $shift->id,
        'round_number' => 1,
        'start_time' => '08:00:00',
        'end_time' => '16:00:00',
        'status' => 'scheduled',
    ]);
    $wednesday->days()->create(['day_of_week' => 3]);
    $wednesday->checkpoints()->attach($checkpoint->id, ['sequence_number' => 1]);

    $dashboard = $this->actingAs($admin)->get(route('dashboard'))->assertOk();
    expect($dashboard->viewData('totalRoutes'))->toBe(0);

    $report = $this->actingAs($admin)
        ->get(route('patrol-history.report', ['date' => '2026-11-16']))
        ->assertOk();

    expect($report->viewData('report')['summary']['total'])->toBe(0);

    $monday = PatrolSchedule::create([
        'schedule_name' => 'Senin Laporan',
        'area_id' => $area->id,
        'shift_id' => $shift->id,
        'round_number' => 1,
        'start_time' => '08:00:00',
        'end_time' => '16:00:00',
        'status' => 'scheduled',
    ]);
    $monday->days()->create(['day_of_week' => 1]);
    $monday->checkpoints()->attach($checkpoint->id, ['sequence_number' => 1]);

    $dashboard = $this->actingAs($admin)->get(route('dashboard'))->assertOk();
    expect($dashboard->viewData('totalRoutes'))->toBe(1);

    $report = $this->actingAs($admin)
        ->get(route('patrol-history.report', ['date' => '2026-11-16']))
        ->assertOk();

    expect($report->viewData('report')['summary']['total'])->toBe(1);
});
