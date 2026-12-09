<?php

use App\Models\Area;
use App\Models\Checkpoint;
use App\Models\PatrolLog;
use App\Models\PatrolSchedule;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function perimeterUser(string $roleName): User
{
    $role = Role::firstOrCreate(
        ['role_name' => $roleName],
        ['description' => $roleName]
    );

    return User::factory()->create(['role_id' => $role->id]);
}

function perimeterArea(string $type = 'perimeter'): Area
{
    return Area::create([
        'area_name' => 'Perimeter '.uniqid(),
        'area_code' => 'PRM-'.uniqid(),
        'patrol_type' => $type,
    ]);
}

/**
 * @return array{0: PatrolSchedule, 1: array<int, Checkpoint>}
 */
function perimeterSchedule(Area $area, array $barcodes): array
{
    $schedule = PatrolSchedule::create([
        'schedule_name' => 'Rute Perimeter',
        'area_id' => $area->id,
        'round_number' => 1,
        'start_time' => '08:00:00',
        'end_time' => '16:00:00',
        'status' => 'ongoing',
    ]);

    $checkpoints = [];

    foreach ($barcodes as $index => $barcode) {
        $checkpoint = Checkpoint::create([
            'area_id' => $area->id,
            'checkpoint_name' => 'Pos Perimeter '.($index + 1),
            'barcode' => $barcode,
            'status' => 'active',
        ]);
        $schedule->checkpoints()->attach($checkpoint->id, [
            'sequence_number' => $index + 1,
        ]);
        $checkpoints[] = $checkpoint;
    }

    return [$schedule, $checkpoints];
}

function perimeterPhotos(int $count = 3): array
{
    return array_map(
        fn (int $index) => UploadedFile::fake()->image("perimeter-{$index}.png"),
        range(1, $count)
    );
}

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));
    Storage::fake('local');
});

test('perimeter area generates QR code and printable label', function () {
    $admin = perimeterUser('Admin');

    $this->actingAs($admin)->post('/areas', [
        'area_name' => 'Perimeter Gedung',
        'area_code' => 'PRM-GEDUNG',
        'patrol_type' => 'perimeter',
        'description' => 'Area luar gedung',
    ])->assertRedirect(route('areas.index'));

    $area = Area::where('area_code', 'PRM-GEDUNG')->firstOrFail();

    $this->actingAs($admin)->post(route('areas.checkpoints.store', $area), [
        'checkpoint_name' => 'Pagar Utara',
        'status' => 'active',
    ])->assertRedirect(route('areas.show', $area));

    $checkpoint = $area->checkpoints()->where('checkpoint_name', 'Pagar Utara')->firstOrFail();

    expect($area->patrol_type)->toBe('perimeter')
        ->and($checkpoint->barcode)->toStartWith('PRM-');

    $this->actingAs($admin)
        ->get(route('areas.checkpoints.labels', $area))
        ->assertOk()
        ->assertSee('Pagar Utara')
        ->assertSee($checkpoint->barcode);
});

test('changing indoor area to perimeter generates QR codes for existing checkpoints', function () {
    $admin = perimeterUser('Admin');
    $area = perimeterArea('indoor');
    $checkpoint = Checkpoint::create([
        'area_id' => $area->id,
        'checkpoint_name' => 'Pos Lama',
        'status' => 'active',
    ]);

    $this->actingAs($admin)->put(route('areas.update', $area), [
        'area_name' => $area->area_name,
        'area_code' => $area->area_code,
        'patrol_type' => 'perimeter',
    ])->assertRedirect(route('areas.show', $area));

    expect($checkpoint->refresh()->barcode)->toStartWith('PRM-');
});

test('perimeter QR code can be resolved and scanned with photos', function () {
    $guard = perimeterUser('Security Guard');
    $area = perimeterArea();
    [$schedule, $checkpoints] = perimeterSchedule($area, ['PRM-TEST-001', 'PRM-TEST-002']);

    $this->actingAs($guard)->postJson(route('member.patrol.resolve-barcode'), [
        'patrol_schedule_id' => $schedule->id,
        'barcode' => 'prm-test-001',
    ])->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('checkpoint.name', $checkpoints[0]->checkpoint_name);

    $this->actingAs($guard)->post(route('member.patrol.scan'), [
        'patrol_schedule_id' => $schedule->id,
        'barcode' => 'PRM-TEST-001',
        'photos' => perimeterPhotos(),
    ])->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('scanned_count', 1);

    expect(PatrolLog::where('patrol_schedule_id', $schedule->id)
        ->where('checkpoint_id', $checkpoints[0]->id)
        ->count())->toBe(1);

    $this->actingAs($guard)->postJson(route('member.patrol.resolve-barcode'), [
        'patrol_schedule_id' => $schedule->id,
        'barcode' => 'PRM-TEST-001',
    ])->assertStatus(422);
});

test('perimeter scan rejects wrong QR code and indoor schedule rejects QR code', function () {
    $guard = perimeterUser('Security Guard');
    $perimeterArea = perimeterArea();
    [$perimeterSchedule] = perimeterSchedule($perimeterArea, ['PRM-VALID-001']);

    $this->actingAs($guard)->postJson(route('member.patrol.resolve-barcode'), [
        'patrol_schedule_id' => $perimeterSchedule->id,
        'barcode' => 'PRM-SALAH-999',
    ])->assertStatus(422);

    $this->actingAs($guard)->post(route('member.patrol.scan'), [
        'patrol_schedule_id' => $perimeterSchedule->id,
        'barcode' => 'PRM-SALAH-999',
        'photos' => perimeterPhotos(),
    ])->assertStatus(422);

    $indoorArea = perimeterArea('indoor');
    [$indoorSchedule, $indoorCheckpoints] = perimeterSchedule($indoorArea, [null]);
    $indoorCheckpoints[0]->update(['barcode' => 'INDOOR-001']);

    $this->actingAs($guard)->post(route('member.patrol.scan'), [
        'patrol_schedule_id' => $indoorSchedule->id,
        'barcode' => 'INDOOR-001',
        'photos' => perimeterPhotos(),
    ])->assertStatus(422)
        ->assertJsonPath('message', 'QR Code hanya digunakan untuk area perimeter.');
});

test('member patrol page does not expose perimeter QR code values', function () {
    $guard = perimeterUser('Security Guard');
    $area = perimeterArea();
    [, $checkpoints] = perimeterSchedule($area, ['PRM-SECRET-001']);

    $this->actingAs($guard)
        ->get(route('member.patrol'))
        ->assertOk()
        ->assertSee('Perimeter • QR Code', false)
        ->assertDontSee($checkpoints[0]->barcode);
});
