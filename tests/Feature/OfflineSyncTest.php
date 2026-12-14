<?php

use App\Models\Area;
use App\Models\Checkpoint;
use App\Models\Incident;
use App\Models\PatrolLog;
use App\Models\PatrolSchedule;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function offlineSyncUser(string $roleName): User
{
    $role = Role::firstOrCreate(
        ['role_name' => $roleName],
        ['description' => $roleName]
    );

    return User::factory()->create(['role_id' => $role->id]);
}

function offlineSyncArea(): Area
{
    return Area::create([
        'area_name' => 'Area Offline',
        'area_code' => 'OFF-'.uniqid(),
        'patrol_type' => 'indoor',
    ]);
}

function offlineSyncSchedule(Area $area): PatrolSchedule
{
    $schedule = PatrolSchedule::create([
        'schedule_name' => 'Rute Offline',
        'area_id' => $area->id,
        'start_time' => '08:00:00',
        'end_time' => '10:00:00',
        'status' => 'scheduled',
    ]);

    $schedule->areas()->attach($area->id);

    return $schedule;
}

function offlineSyncCheckpoint(Area $area, string $name = 'Pos Offline'): Checkpoint
{
    return Checkpoint::create([
        'area_id' => $area->id,
        'checkpoint_name' => $name,
        'status' => 'active',
    ]);
}

function offlineSyncPhotos(int $count = 3): array
{
    return array_map(
        fn (int $index) => UploadedFile::fake()->image("offline-{$index}.png", 800, 600),
        range(1, $count)
    );
}

test('scan offline memakai captured_at dan ditandai late sync', function () {
    Storage::fake('local');
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    $guard = offlineSyncUser('Security Guard');
    $area = offlineSyncArea();
    $schedule = offlineSyncSchedule($area);
    $checkpoint = offlineSyncCheckpoint($area);
    $schedule->checkpoints()->attach($checkpoint->id, ['sequence_number' => 1]);

    $uuid = (string) Str::uuid();

    $this->actingAs($guard)
        ->post(route('member.patrol.sync'), [
            'patrol_schedule_id' => $schedule->id,
            'checkpoint_id' => $checkpoint->id,
            'captured_at' => '2026-11-19 09:00:00',
            'client_uuid' => $uuid,
            'photos' => offlineSyncPhotos(),
        ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('late_sync', true);

    $log = PatrolLog::firstOrFail();

    expect($log->scanned_at->toDateTimeString())->toBe('2026-11-19 09:00:00')
        ->and($log->operational_date->toDateString())->toBe('2026-11-19')
        ->and($log->is_late_sync)->toBeTrue()
        ->and($log->synced_at)->not->toBeNull()
        ->and($log->client_uuid)->toBe($uuid);
});

test('retry scan dengan client_uuid yang sama tidak membuat log ganda', function () {
    Storage::fake('local');
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    $guard = offlineSyncUser('Security Guard');
    $area = offlineSyncArea();
    $schedule = offlineSyncSchedule($area);
    $checkpoint = offlineSyncCheckpoint($area);
    $schedule->checkpoints()->attach($checkpoint->id, ['sequence_number' => 1]);

    $payload = [
        'patrol_schedule_id' => $schedule->id,
        'checkpoint_id' => $checkpoint->id,
        'captured_at' => '2026-11-19 09:00:00',
        'client_uuid' => (string) Str::uuid(),
    ];

    $this->actingAs($guard)
        ->post(route('member.patrol.sync'), $payload + ['photos' => offlineSyncPhotos()], ['Accept' => 'application/json'])
        ->assertOk();

    $this->actingAs($guard)
        ->post(route('member.patrol.sync'), $payload + ['photos' => offlineSyncPhotos()], ['Accept' => 'application/json'])
        ->assertOk();

    expect(PatrolLog::count())->toBe(1);
    $this->assertDatabaseCount('patrol_log_photos', 3);
});

test('scan dengan waktu capture di luar window ditolak', function () {
    Storage::fake('local');
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    $guard = offlineSyncUser('Security Guard');
    $area = offlineSyncArea();
    $schedule = offlineSyncSchedule($area);
    $checkpoint = offlineSyncCheckpoint($area);
    $schedule->checkpoints()->attach($checkpoint->id, ['sequence_number' => 1]);

    $this->actingAs($guard)
        ->post(route('member.patrol.sync'), [
            'patrol_schedule_id' => $schedule->id,
            'checkpoint_id' => $checkpoint->id,
            'captured_at' => '2026-11-19 07:00:00',
            'client_uuid' => (string) Str::uuid(),
            'photos' => offlineSyncPhotos(),
        ], ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    expect(PatrolLog::count())->toBe(0);
});

test('insiden offline idempoten dan memakai captured_at sebagai reported_at', function () {
    Storage::fake('local');
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    $guard = offlineSyncUser('Security Guard');
    $area = offlineSyncArea();
    $uuid = (string) Str::uuid();

    $payload = [
        'title' => 'Lampu koridor mati saat offline',
        'category' => 'kerusakan',
        'priority' => 'high',
        'area_id' => $area->id,
        'description' => 'Lampu mati sejak shift malam dimulai.',
        'captured_at' => '2026-11-19 09:30:00',
        'client_uuid' => $uuid,
    ];

    $this->actingAs($guard)
        ->post(route('member.incidents.sync'), $payload + [
            'photos' => offlineSyncPhotos(2),
        ], ['Accept' => 'application/json'])
        ->assertCreated();

    $this->actingAs($guard)
        ->post(route('member.incidents.sync'), $payload + [
            'photos' => offlineSyncPhotos(2),
        ], ['Accept' => 'application/json'])
        ->assertCreated();

    expect(Incident::count())->toBe(1);

    $incident = Incident::firstOrFail();

    expect($incident->reported_at->toDateTimeString())->toBe('2026-11-19 09:30:00')
        ->and($incident->synced_at)->not->toBeNull()
        ->and($incident->client_uuid)->toBe($uuid)
        ->and($incident->photos()->count())->toBe(2);

    $this->assertDatabaseCount('file_storage', 2);
});

test('offline bootstrap menyediakan jadwal, checkpoint, dan area untuk cache PWA', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 09:00:00'));

    $guard = offlineSyncUser('Security Guard');
    $area = offlineSyncArea();
    $schedule = offlineSyncSchedule($area);
    $checkpoint = offlineSyncCheckpoint($area);
    $schedule->checkpoints()->attach($checkpoint->id, ['sequence_number' => 1]);

    $response = $this->actingAs($guard)
        ->getJson(route('member.offline.bootstrap'))
        ->assertOk()
        ->assertJsonPath('schedules.0.id', $schedule->id)
        ->assertJsonPath('schedules.0.name', 'Rute Offline')
        ->assertJsonPath('schedules.0.checkpoints.0.id', $checkpoint->id)
        ->assertJsonPath('schedules.0.patrol_type', 'indoor')
        ->assertJsonPath('areas.0.id', $area->id);

    expect($response->json('server_time'))->not->toBeNull();
});
