<?php

use App\Models\Area;
use App\Models\Checkpoint;
use App\Models\PatrolLog;
use App\Models\PatrolSchedule;
use App\Models\Role;
use App\Models\Shift;
use App\Models\User;
use App\Support\PatrolOccurrence;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function operationalUserWithRole(string $roleName): User
{
    $role = Role::firstOrCreate(
        ['role_name' => $roleName],
        ['description' => $roleName]
    );

    return User::factory()->create(['role_id' => $role->id]);
}

function operationalArea(): Area
{
    return Area::create([
        'area_name' => 'Area Operasional',
        'area_code' => 'AREA-OP',
    ]);
}

/**
 * @return array{0: PatrolSchedule, 1: array<int, Checkpoint>}
 */
function operationalSchedule(
    Area $area,
    string $start,
    string $end,
    array $checkpointNames,
    string $status = 'scheduled',
): array {
    $shift = Shift::create([
        'shift_name' => $end <= $start ? 'Malam' : 'Pagi',
        'start_time' => $start,
        'end_time' => $end,
        'status' => 'active',
    ]);

    $schedule = PatrolSchedule::create([
        'schedule_name' => 'Rute Operasional',
        'area_id' => $area->id,
        'shift_id' => $shift->id,
        'round_number' => 1,
        'start_time' => $start,
        'end_time' => $end,
        'status' => $status,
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

function operationalLog(
    PatrolSchedule $schedule,
    Checkpoint $checkpoint,
    User $guard,
    Carbon $scannedAt,
): PatrolLog {
    return PatrolLog::create([
        'patrol_schedule_id' => $schedule->id,
        'checkpoint_id' => $checkpoint->id,
        'user_id' => $guard->id,
        'scanned_at' => $scannedAt,
        'photo_path' => 'patrol-photos/test.jpg',
        'status' => 'on_time',
    ]);
}

function operationalPhotos(int $count = 3): array
{
    return array_map(
        fn (int $index) => UploadedFile::fake()->image("operasional-{$index}.png", 800, 600),
        range(1, $count)
    );
}

afterEach(function () {
    Carbon::setTestNow();
});

test('window occurrence shift malam mengikuti tanggal mulai shift', function () {
    $schedule = new PatrolSchedule([
        'start_time' => '20:00:00',
        'end_time' => '08:00:00',
    ]);

    [$start, $end] = PatrolOccurrence::window($schedule, Carbon::parse('2026-11-19 10:15:00'));
    expect($start->toDateTimeString())->toBe('2026-11-19 20:00:00')
        ->and($end->toDateTimeString())->toBe('2026-11-20 08:00:00')
        ->and(PatrolOccurrence::operationalDate($schedule, Carbon::parse('2026-11-19 10:15:00')))
        ->toBe('2026-11-19');

    [$start, $end] = PatrolOccurrence::window($schedule, Carbon::parse('2026-11-19 02:00:00'));
    expect($start->toDateTimeString())->toBe('2026-11-18 20:00:00')
        ->and($end->toDateTimeString())->toBe('2026-11-19 08:00:00')
        ->and(PatrolOccurrence::operationalDate($schedule, Carbon::parse('2026-11-19 02:00:00')))
        ->toBe('2026-11-18');

    [$start, $end] = PatrolOccurrence::window($schedule, Carbon::parse('2026-11-19 21:00:00'));
    expect($start->toDateTimeString())->toBe('2026-11-19 20:00:00')
        ->and($end->toDateTimeString())->toBe('2026-11-20 08:00:00');

    [$start, $end] = PatrolOccurrence::window($schedule, Carbon::parse('2026-11-19 08:00:00'));
    expect($start->toDateTimeString())->toBe('2026-11-18 20:00:00')
        ->and($end->toDateTimeString())->toBe('2026-11-19 08:00:00');

    [$start, $end] = PatrolOccurrence::window($schedule, Carbon::parse('2026-11-19 20:00:00'));
    expect($start->toDateTimeString())->toBe('2026-11-19 20:00:00')
        ->and($end->toDateTimeString())->toBe('2026-11-20 08:00:00');
});

test('dashboard tidak menandai shift malam terlewat sebelum jadwal malam dimulai', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 10:15:00'));

    $admin = operationalUserWithRole('Admin');
    $guard = operationalUserWithRole('Security Guard');
    $area = operationalArea();
    [$schedule, $checkpoints] = operationalSchedule(
        $area,
        '20:00:00',
        '08:00:00',
        ['Pos Malam 1', 'Pos Malam 2', 'Pos Malam 3']
    );

    $log = operationalLog(
        $schedule,
        $checkpoints[0],
        $guard,
        Carbon::parse('2026-11-19 02:00:00')
    );

    expect($log->operational_date?->toDateString())->toBe('2026-11-18');

    $response = $this->actingAs($admin)->get('/dashboard')->assertOk();

    expect($response->viewData('patrolStatus'))->toMatchArray([
        'sudah' => 0,
        'menunggu' => 3,
        'terlewatkan' => 0,
    ]);
    expect($response->viewData('completedOnTime'))->toBe(0)
        ->and($response->viewData('missedCheckpoints'))->toBe(0);

    $this->travelTo(Carbon::parse('2026-11-19 02:00:00'));

    $response = $this->actingAs($admin)->get('/dashboard')->assertOk();

    expect($response->viewData('patrolStatus'))->toMatchArray([
        'sudah' => 1,
        'menunggu' => 2,
        'terlewatkan' => 0,
    ]);
    expect($response->viewData('completedOnTime'))->toBe(1)
        ->and($response->viewData('missedCheckpoints'))->toBe(0);
});

test('riwayat patroli memfilter berdasarkan tanggal operasional', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 02:00:00'));

    $admin = operationalUserWithRole('Admin');
    $guard = operationalUserWithRole('Security Guard');
    $area = operationalArea();
    [$schedule, $checkpoints] = operationalSchedule(
        $area,
        '20:00:00',
        '08:00:00',
        ['Pos Malam Riwayat']
    );

    operationalLog(
        $schedule,
        $checkpoints[0],
        $guard,
        Carbon::parse('2026-11-19 02:00:00')
    );

    $this->travelTo(Carbon::parse('2026-11-19 10:15:00'));

    $today = $this->actingAs($admin)
        ->get(route('patrol-history.index'))
        ->assertOk();

    expect($today->viewData('stats')['total'])->toBe(0);
    $today->assertDontSee('Pos Malam Riwayat');

    $yesterday = $this->actingAs($admin)
        ->get(route('patrol-history.index', [
            'date_from' => '2026-11-18',
            'date_to' => '2026-11-18',
        ]))
        ->assertOk();

    expect($yesterday->viewData('stats')['total'])->toBe(1);
    $yesterday->assertSee('Pos Malam Riwayat');
});

test('scan shift malam dini hari diterima dan memakai tanggal operasional sebelumnya', function () {
    Storage::fake('local');
    Carbon::setTestNow(Carbon::parse('2026-11-19 02:00:00'));

    $guard = operationalUserWithRole('Security Guard');
    $area = operationalArea();
    [$schedule, $checkpoints] = operationalSchedule(
        $area,
        '20:00:00',
        '08:00:00',
        ['Pos Dini Hari 1', 'Pos Dini Hari 2']
    );

    $payload = [
        'patrol_schedule_id' => $schedule->id,
        'checkpoint_id' => $checkpoints[0]->id,
        'photos' => operationalPhotos(3),
    ];

    $this->actingAs($guard)
        ->post(route('member.patrol.scan'), $payload, ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('scanned_count', 1)
        ->assertJsonPath('total_checkpoints', 2);

    $log = PatrolLog::firstOrFail();
    expect($log->operational_date?->toDateString())->toBe('2026-11-18')
        ->and($log->scanned_at?->toDateTimeString())->toBe('2026-11-19 02:00:00');

    $this->travelTo(Carbon::parse('2026-11-19 02:05:00'));

    $this->actingAs($guard)
        ->post(route('member.patrol.scan'), $payload, ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonPath('success', false);
});

test('beranda member menghitung progress shift malam pada dini hari', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 02:00:00'));

    $guard = operationalUserWithRole('Security Guard');
    $area = operationalArea();
    [$schedule, $checkpoints] = operationalSchedule(
        $area,
        '20:00:00',
        '08:00:00',
        ['Pos Member 1', 'Pos Member 2']
    );

    operationalLog(
        $schedule,
        $checkpoints[0],
        $guard,
        Carbon::parse('2026-11-19 01:00:00')
    );

    $response = $this->actingAs($guard)->get(route('member.dashboard'))->assertOk();

    expect($response->viewData('stats'))->toMatchArray([
        'jadwal_total' => 1,
        'cp_selesai' => 1,
        'cp_terlewat' => 1,
    ]);
});
