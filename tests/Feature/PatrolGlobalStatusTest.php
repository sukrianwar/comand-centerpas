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

function patrolGlobalUser(string $roleName): User
{
    $role = Role::firstOrCreate(
        ['role_name' => $roleName],
        ['description' => $roleName]
    );

    return User::factory()->create(['role_id' => $role->id]);
}

function patrolGlobalArea(): Area
{
    return Area::create([
        'area_name' => 'Gedung Utama',
        'area_code' => 'GDG-01',
    ]);
}

function patrolGlobalCheckpoint(Area $area, string $name): Checkpoint
{
    return Checkpoint::create([
        'area_id' => $area->id,
        'checkpoint_name' => $name,
        'status' => 'active',
    ]);
}

function patrolGlobalSchedule(Area $area, array $checkpointIds, string $name = 'Rute Global'): PatrolSchedule
{
    $schedule = PatrolSchedule::create([
        'schedule_name' => $name,
        'area_id' => $area->id,
        'round_number' => 1,
        'start_time' => '08:00:00',
        'end_time' => '16:00:00',
        'status' => 'ongoing',
    ]);

    foreach ($checkpointIds as $index => $checkpointId) {
        $schedule->checkpoints()->attach($checkpointId, [
            'sequence_number' => $index + 1,
        ]);
    }

    return $schedule;
}

function patrolGlobalPhotos(int $count = 3): array
{
    return array_map(
        fn (int $index) => UploadedFile::fake()->image("proof-{$index}.png"),
        range(1, $count)
    );
}

function patrolGlobalScan(User $user, PatrolSchedule $schedule, Checkpoint $checkpoint)
{
    return test()->actingAs($user)->post('/member/patrol/scan', [
        'patrol_schedule_id' => $schedule->id,
        'checkpoint_id' => $checkpoint->id,
        'photos' => patrolGlobalPhotos(),
    ]);
}

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));
    Storage::fake('local');
});

test('checkpoint yang discan satu akun tampil selesai di akun lain', function () {
    $guardA = patrolGlobalUser('Security Guard');
    $guardB = patrolGlobalUser('Security Guard');
    $area = patrolGlobalArea();
    $cp1 = patrolGlobalCheckpoint($area, 'CP 1');
    $cp2 = patrolGlobalCheckpoint($area, 'CP 2');
    $schedule = patrolGlobalSchedule($area, [$cp1->id, $cp2->id]);

    patrolGlobalScan($guardA, $schedule, $cp1)
        ->assertOk()
        ->assertJsonPath('success', true);

    $response = $this->actingAs($guardB)->get('/member/patrol');
    $response->assertOk();

    $visibleSchedule = $response->viewData('activeSchedules')->firstWhere('id', $schedule->id);

    expect($visibleSchedule)->not->toBeNull();
    expect($visibleSchedule->scannedCheckpointIds)->toContain($cp1->id);
    expect($visibleSchedule->scannedCheckpointIds)->not->toContain($cp2->id);
});

test('petugas lain tidak bisa scan ulang checkpoint yang sudah dicatat', function () {
    $guardA = patrolGlobalUser('Security Guard');
    $guardB = patrolGlobalUser('Security Guard');
    $area = patrolGlobalArea();
    $cp1 = patrolGlobalCheckpoint($area, 'CP 1');
    $schedule = patrolGlobalSchedule($area, [$cp1->id]);

    patrolGlobalScan($guardA, $schedule, $cp1)->assertOk();

    patrolGlobalScan($guardB, $schedule, $cp1)
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    expect(PatrolLog::where('patrol_schedule_id', $schedule->id)
        ->where('checkpoint_id', $cp1->id)
        ->count())->toBe(1);
});

test('checkpoint yang sama tetap bisa discan pada jadwal berbeda', function () {
    $guardA = patrolGlobalUser('Security Guard');
    $guardB = patrolGlobalUser('Security Guard');
    $area = patrolGlobalArea();
    $cp1 = patrolGlobalCheckpoint($area, 'CP 1');

    $scheduleA = patrolGlobalSchedule($area, [$cp1->id], 'Rute Pagi');
    $scheduleB = patrolGlobalSchedule($area, [$cp1->id], 'Rute Siang');

    patrolGlobalScan($guardA, $scheduleA, $cp1)->assertOk();

    patrolGlobalScan($guardB, $scheduleB, $cp1)
        ->assertOk()
        ->assertJsonPath('success', true);

    expect(PatrolLog::count())->toBe(2);
});

test('statistik beranda member menghitung progress global', function () {
    $guardA = patrolGlobalUser('Security Guard');
    $guardB = patrolGlobalUser('Security Guard');
    $area = patrolGlobalArea();
    $cp1 = patrolGlobalCheckpoint($area, 'CP 1');
    $cp2 = patrolGlobalCheckpoint($area, 'CP 2');
    $schedule = patrolGlobalSchedule($area, [$cp1->id, $cp2->id]);

    patrolGlobalScan($guardA, $schedule, $cp1)->assertOk();

    $response = $this->actingAs($guardB)->get('/member');
    $response->assertOk();

    expect($response->viewData('stats'))->toMatchArray([
        'jadwal_total' => 1,
        'cp_selesai' => 1,
        'cp_terlewat' => 1,
    ]);
});

test('halaman riwayat tetap menampilkan log milik akun sendiri', function () {
    $guardA = patrolGlobalUser('Security Guard');
    $guardB = patrolGlobalUser('Security Guard');
    $area = patrolGlobalArea();
    $cp1 = patrolGlobalCheckpoint($area, 'CP 1');
    $schedule = patrolGlobalSchedule($area, [$cp1->id]);

    patrolGlobalScan($guardA, $schedule, $cp1)->assertOk();

    $ownHistory = $this->actingAs($guardA)->get('/member/riwayat');
    $ownHistory->assertOk();
    expect($ownHistory->viewData('logs')->total())->toBe(1);

    $otherHistory = $this->actingAs($guardB)->get('/member/riwayat');
    $otherHistory->assertOk();
    expect($otherHistory->viewData('logs')->total())->toBe(0);
});

test('member checkpoint tab shows global completed and waiting checkpoints', function () {
    $guardA = patrolGlobalUser('Security Guard');
    $guardB = patrolGlobalUser('Security Guard');
    $area = patrolGlobalArea();
    $cp1 = patrolGlobalCheckpoint($area, 'CP Global 1');
    $cp2 = patrolGlobalCheckpoint($area, 'CP Global 2');
    $schedule = patrolGlobalSchedule($area, [$cp1->id, $cp2->id], 'Rute Status Global');

    patrolGlobalScan($guardA, $schedule, $cp1)->assertOk();

    $response = $this->actingAs($guardB)
        ->get(route('member.riwayat.checkpoints'))
        ->assertOk()
        ->assertSee('Status Checkpoint')
        ->assertSee('CP Global 1')
        ->assertSee('CP Global 2')
        ->assertSee('Selesai')
        ->assertSee('Menunggu')
        ->assertSee($guardA->name);

    expect($response->viewData('report')['summary'])->toMatchArray([
        'total' => 2,
        'selesai' => 1,
        'menunggu' => 1,
        'terlewat' => 0,
    ]);

    $this->actingAs($guardB)
        ->get(route('member.riwayat.checkpoints', ['status' => 'menunggu']))
        ->assertOk()
        ->assertSee('CP Global 2')
        ->assertDontSee('CP Global 1');
});

test('member scan history displays operational date and scan time', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-18 12:00:00'));

    $guard = patrolGlobalUser('Security Guard');
    $area = patrolGlobalArea();
    $checkpoint = patrolGlobalCheckpoint($area, 'CP Malam Member');
    $schedule = PatrolSchedule::create([
        'schedule_name' => 'Rute Malam Member',
        'area_id' => $area->id,
        'round_number' => 1,
        'start_time' => '20:00:00',
        'end_time' => '08:00:00',
        'status' => 'scheduled',
    ]);
    $schedule->checkpoints()->attach($checkpoint->id, ['sequence_number' => 1]);

    Carbon::setTestNow(Carbon::parse('2026-11-19 02:00:00'));

    PatrolLog::create([
        'patrol_schedule_id' => $schedule->id,
        'checkpoint_id' => $checkpoint->id,
        'user_id' => $guard->id,
        'scanned_at' => now(),
        'photo_path' => 'patrol-photos/member-night.jpg',
        'status' => 'on_time',
    ]);

    $this->actingAs($guard)
        ->get(route('member.riwayat', [
            'date_from' => '2026-11-18',
            'date_to' => '2026-11-18',
        ]))
        ->assertOk()
        ->assertSee('CP Malam Member')
        ->assertSee('Operasional 18 Nov 2026')
        ->assertSee('Scan 19 Nov 2026, 02:00');
});

test('member scan history validates the date range', function () {
    $guard = patrolGlobalUser('Security Guard');

    $response = $this->actingAs($guard)
        ->from(route('member.riwayat'))
        ->get(route('member.riwayat', [
            'date_from' => '2026-11-19',
            'date_to' => '2026-11-18',
        ]));

    $response->assertRedirect(route('member.riwayat'))
        ->assertSessionHasErrors('date_to');

    $this->actingAs($guard)
        ->get(route('member.riwayat'))
        ->assertOk()
        ->assertSee('Filter tidak valid')
        ->assertSee('value="2026-11-19"', false)
        ->assertSee('value="2026-11-18"', false);
});
