<?php

use App\Models\Area;
use App\Models\Checkpoint;
use App\Models\PatrolSchedule;
use App\Models\Role;
use App\Models\Shift;
use App\Models\User;

function scheduleFormUser(): User
{
    $role = Role::firstOrCreate(
        ['role_name' => 'Admin'],
        ['description' => 'Admin']
    );

    return User::factory()->create(['role_id' => $role->id]);
}

function scheduleFormArea(string $name = 'Area Form'): Area
{
    return Area::create([
        'area_name' => $name,
        'area_code' => 'FORM-'.uniqid(),
        'patrol_type' => 'indoor',
    ]);
}

function scheduleFormShift(): Shift
{
    return Shift::create([
        'shift_name' => 'Pagi',
        'shift_code' => 'SFT-'.uniqid(),
        'start_time' => '07:00:00',
        'end_time' => '15:00:00',
        'status' => 'active',
    ]);
}

function scheduleFormCheckpoint(Area $area, string $name = 'Pos Utama'): Checkpoint
{
    return Checkpoint::create([
        'area_id' => $area->id,
        'checkpoint_name' => $name,
        'status' => 'active',
    ]);
}

function scheduleFormPayload(Area $area, Shift $shift, array $checkpoints, array $overrides = []): array
{
    return array_merge([
        'schedule_name' => 'Jadwal Form Uji',
        'area_ids' => [$area->id],
        'shift_id' => $shift->id,
        'round_number' => 1,
        'repeat_type' => 'daily',
        'start_time' => '08:00',
        'end_time' => '16:00',
        'status' => 'scheduled',
        'checkpoints' => $checkpoints,
    ], $overrides);
}

test('form create menampilkan input nama manual dan pilihan area', function () {
    $admin = scheduleFormUser();
    scheduleFormArea();
    scheduleFormShift();

    $this->actingAs($admin)
        ->get(route('patrol-schedules.create'))
        ->assertOk()
        ->assertSee('name="schedule_name"', false)
        ->assertSee('Pilih Area')
        ->assertSee('Pilih semua area')
        ->assertSee('Pilih semua checkpoint di area terpilih')
        ->assertSee('Urutan Rute')
        ->assertDontSee('(otomatis)');
});

test('store menyimpan nama jadwal dari input manual', function () {
    $admin = scheduleFormUser();
    $area = scheduleFormArea();
    $shift = scheduleFormShift();
    $checkpoint = scheduleFormCheckpoint($area);

    $this->actingAs($admin)
        ->post(route('patrol-schedules.store'), scheduleFormPayload(
            $area,
            $shift,
            [$checkpoint->id],
            ['schedule_name' => 'Patroli Gerbang Utama']
        ))
        ->assertRedirect(route('patrol-schedules.index'));

    expect(PatrolSchedule::firstOrFail()->schedule_name)->toBe('Patroli Gerbang Utama');
});

test('store menolak checkpoint dari area yang berbeda', function () {
    $admin = scheduleFormUser();
    $areaA = scheduleFormArea('Area A');
    $areaB = scheduleFormArea('Area B');
    $shift = scheduleFormShift();
    $checkpointB = scheduleFormCheckpoint($areaB, 'Pos Area B');

    $this->actingAs($admin)
        ->post(route('patrol-schedules.store'), scheduleFormPayload(
            $areaA,
            $shift,
            [$checkpointB->id]
        ))
        ->assertSessionHasErrors('checkpoints.0');

    expect(PatrolSchedule::count())->toBe(0);
});

test('form edit menampilkan input nama manual dan pilihan area', function () {
    $admin = scheduleFormUser();
    $area = scheduleFormArea();
    $shift = scheduleFormShift();
    $checkpoint = scheduleFormCheckpoint($area);

    $schedule = PatrolSchedule::create([
        'schedule_name' => 'Nama Jadwal Lama',
        'area_id' => $area->id,
        'shift_id' => $shift->id,
        'round_number' => 1,
        'start_time' => '08:00',
        'end_time' => '16:00',
        'status' => 'scheduled',
    ]);
    $schedule->checkpoints()->attach($checkpoint->id, ['sequence_number' => 1]);

    $this->actingAs($admin)
        ->get(route('patrol-schedules.edit', $schedule))
        ->assertOk()
        ->assertSee('name="schedule_name"', false)
        ->assertSee('value="Nama Jadwal Lama"', false)
        ->assertSee('Pilih Area')
        ->assertSee('Pilih semua area')
        ->assertSee('Pilih semua checkpoint di area terpilih')
        ->assertSee('Urutan Rute')
        ->assertDontSee('(otomatis)');
});

test('form edit menampilkan jam format H:i dan ringkasan error validasi', function () {
    $admin = scheduleFormUser();
    $area = scheduleFormArea();
    $shift = scheduleFormShift();
    $checkpoint = scheduleFormCheckpoint($area);

    $schedule = PatrolSchedule::create([
        'schedule_name' => 'Nama Jadwal Lama',
        'area_id' => $area->id,
        'shift_id' => $shift->id,
        'round_number' => 1,
        'start_time' => '08:00:00',
        'end_time' => '16:00:00',
        'status' => 'scheduled',
    ]);
    $schedule->areas()->attach($area->id);
    $schedule->checkpoints()->attach($checkpoint->id, ['sequence_number' => 1]);

    $this->actingAs($admin)
        ->get(route('patrol-schedules.edit', $schedule))
        ->assertOk()
        ->assertSee('value="08:00"', false)
        ->assertSee('data-server-value="08:00"', false)
        ->assertSee('value="16:00"', false)
        ->assertDontSee('value="08:00:00"', false)
        ->assertDontSee('value="16:00:00"', false);
});

test('update jadwal tetap berhasil meski input jam mengirim format dengan detik', function () {
    $admin = scheduleFormUser();
    $area = scheduleFormArea();
    $shift = scheduleFormShift();
    $checkpoint = scheduleFormCheckpoint($area);

    $schedule = PatrolSchedule::create([
        'schedule_name' => 'Nama Lama',
        'area_id' => $area->id,
        'shift_id' => $shift->id,
        'round_number' => 1,
        'start_time' => '08:00:00',
        'end_time' => '16:00:00',
        'status' => 'scheduled',
    ]);
    $schedule->areas()->attach($area->id);
    $schedule->checkpoints()->attach($checkpoint->id, ['sequence_number' => 1]);

    $this->actingAs($admin)
        ->put(route('patrol-schedules.update', $schedule), scheduleFormPayload(
            $area,
            $shift,
            [$checkpoint->id],
            [
                'schedule_name' => 'Nama Baru Setelah Edit',
                'start_time' => '08:00:00',
                'end_time' => '16:00:00',
            ]
        ))
        ->assertRedirect(route('patrol-schedules.index'))
        ->assertSessionHasNoErrors();

    $schedule->refresh();

    expect($schedule->schedule_name)->toBe('Nama Baru Setelah Edit')
        ->and($schedule->start_time)->toBe('08:00')
        ->and($schedule->end_time)->toBe('16:00');
});

test('update mempertahankan nama jadwal manual dan rute area', function () {
    $admin = scheduleFormUser();
    $area = scheduleFormArea();
    $shift = scheduleFormShift();
    $checkpoint = scheduleFormCheckpoint($area);

    $schedule = PatrolSchedule::create([
        'schedule_name' => 'Nama Lama',
        'area_id' => $area->id,
        'shift_id' => $shift->id,
        'round_number' => 1,
        'start_time' => '08:00',
        'end_time' => '16:00',
        'status' => 'scheduled',
    ]);
    $schedule->checkpoints()->attach($checkpoint->id, ['sequence_number' => 1]);

    $this->actingAs($admin)
        ->put(route('patrol-schedules.update', $schedule), scheduleFormPayload(
            $area,
            $shift,
            [$checkpoint->id],
            ['schedule_name' => 'Nama Baru Manual']
        ))
        ->assertRedirect(route('patrol-schedules.index'));

    $schedule->refresh();

    expect($schedule->schedule_name)->toBe('Nama Baru Manual')
        ->and($schedule->checkpoints()->pluck('checkpoints.id')->all())->toBe([$checkpoint->id]);
});

test('store dapat menyimpan lebih dari satu area dan checkpoint dari tiap area', function () {
    $admin = scheduleFormUser();
    $areaA = scheduleFormArea('Area A');
    $areaB = scheduleFormArea('Area B');
    $shift = scheduleFormShift();
    $checkpointA = scheduleFormCheckpoint($areaA, 'Pos A');
    $checkpointB = scheduleFormCheckpoint($areaB, 'Pos B');

    $this->actingAs($admin)
        ->post(route('patrol-schedules.store'), scheduleFormPayload(
            $areaA,
            $shift,
            [$checkpointA->id, $checkpointB->id],
            ['area_ids' => [$areaA->id, $areaB->id]]
        ))
        ->assertRedirect(route('patrol-schedules.index'));

    $schedule = PatrolSchedule::firstOrFail();

    expect($schedule->area_id)->toBe($areaA->id)
        ->and($schedule->areas()->pluck('areas.id')->all())->toEqualCanonicalizing([$areaA->id, $areaB->id])
        ->and($schedule->area_names)->toBe('Area A, Area B')
        ->and($schedule->checkpoints()->count())->toBe(2);
});

test('store menolak kombinasi area dengan tipe patroli berbeda', function () {
    $admin = scheduleFormUser();
    $indoor = scheduleFormArea('Area Indoor');
    $perimeter = Area::create([
        'area_name' => 'Area Perimeter',
        'area_code' => 'FORM-P-'.uniqid(),
        'patrol_type' => 'perimeter',
    ]);
    $shift = scheduleFormShift();
    $checkpointIndoor = scheduleFormCheckpoint($indoor, 'Pos Indoor');
    $checkpointPerimeter = scheduleFormCheckpoint($perimeter, 'Pos Perimeter');

    $this->actingAs($admin)
        ->post(route('patrol-schedules.store'), scheduleFormPayload(
            $indoor,
            $shift,
            [$checkpointIndoor->id, $checkpointPerimeter->id],
            ['area_ids' => [$indoor->id, $perimeter->id]]
        ))
        ->assertSessionHasErrors('area_ids');

    expect(PatrolSchedule::count())->toBe(0);
});

test('filter daftar jadwal mencocokkan area tambahan', function () {
    $admin = scheduleFormUser();
    $areaA = scheduleFormArea('Area Utama');
    $areaB = scheduleFormArea('Area Tambahan');
    $shift = scheduleFormShift();
    $checkpointA = scheduleFormCheckpoint($areaA, 'Pos A');
    $checkpointB = scheduleFormCheckpoint($areaB, 'Pos B');

    $this->actingAs($admin)
        ->post(route('patrol-schedules.store'), scheduleFormPayload(
            $areaA,
            $shift,
            [$checkpointA->id, $checkpointB->id],
            [
                'area_ids' => [$areaA->id, $areaB->id],
                'schedule_name' => 'Rute Gabungan',
            ]
        ))
        ->assertRedirect(route('patrol-schedules.index'));

    $this->actingAs($admin)
        ->get(route('patrol-schedules.index', ['area_id' => $areaB->id]))
        ->assertOk()
        ->assertSee('Rute Gabungan');
});

test('update menyinkronkan daftar area jadwal', function () {
    $admin = scheduleFormUser();
    $areaA = scheduleFormArea('Area A');
    $areaB = scheduleFormArea('Area B');
    $shift = scheduleFormShift();
    $checkpointA = scheduleFormCheckpoint($areaA, 'Pos A');
    $checkpointB = scheduleFormCheckpoint($areaB, 'Pos B');

    $schedule = PatrolSchedule::create([
        'schedule_name' => 'Rute Awal',
        'area_id' => $areaA->id,
        'shift_id' => $shift->id,
        'round_number' => 1,
        'start_time' => '08:00',
        'end_time' => '16:00',
        'status' => 'scheduled',
    ]);
    $schedule->areas()->attach($areaA->id);
    $schedule->checkpoints()->attach($checkpointA->id, ['sequence_number' => 1]);

    $this->actingAs($admin)
        ->put(route('patrol-schedules.update', $schedule), scheduleFormPayload(
            $areaA,
            $shift,
            [$checkpointA->id, $checkpointB->id],
            ['area_ids' => [$areaA->id, $areaB->id]]
        ))
        ->assertRedirect(route('patrol-schedules.index'));

    expect($schedule->fresh()->areas()->pluck('areas.id')->all())
        ->toEqualCanonicalizing([$areaA->id, $areaB->id]);
});
