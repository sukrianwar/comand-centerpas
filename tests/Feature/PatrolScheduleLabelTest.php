<?php

use App\Models\Area;
use App\Models\Checkpoint;
use App\Models\PatrolSchedule;
use App\Models\Role;
use App\Models\User;

function scheduleLabelUser(): User
{
    $role = Role::firstOrCreate(
        ['role_name' => 'Admin'],
        ['description' => 'Admin']
    );

    return User::factory()->create(['role_id' => $role->id]);
}

/**
 * @return array{0: PatrolSchedule, 1: array<int, Checkpoint>}
 */
function scheduleLabelFixture(): array
{
    $area = Area::create([
        'area_name' => 'Perimeter Label',
        'area_code' => 'PRM-'.uniqid(),
        'patrol_type' => 'perimeter',
    ]);

    $schedule = PatrolSchedule::create([
        'schedule_name' => 'Rute Label Jadwal',
        'area_id' => $area->id,
        'round_number' => 2,
        'start_time' => '08:00:00',
        'end_time' => '16:00:00',
        'status' => 'scheduled',
    ]);

    $checkpoints = [
        Checkpoint::create([
            'area_id' => $area->id,
            'checkpoint_name' => 'Titik Cetak Satu',
            'barcode' => 'PRM-LABEL-A1',
            'status' => 'active',
        ]),
        Checkpoint::create([
            'area_id' => $area->id,
            'checkpoint_name' => 'Titik Cetak Dua',
            'barcode' => 'PRM-LABEL-B2',
            'status' => 'active',
        ]),
        Checkpoint::create([
            'area_id' => $area->id,
            'checkpoint_name' => 'Titik Tanpa Barcode',
            'barcode' => null,
            'status' => 'active',
        ]),
        Checkpoint::create([
            'area_id' => $area->id,
            'checkpoint_name' => 'Titik Nonaktif',
            'barcode' => 'PRM-LABEL-C3',
            'status' => 'inactive',
        ]),
    ];

    foreach ($checkpoints as $index => $checkpoint) {
        $schedule->checkpoints()->attach($checkpoint->id, [
            'sequence_number' => $index + 1,
        ]);
    }

    return [$schedule, $checkpoints];
}

test('schedule labels print only active barcoded checkpoints in route order', function () {
    $user = scheduleLabelUser();
    [$schedule, $checkpoints] = scheduleLabelFixture();

    $this->actingAs($user)
        ->get(route('patrol-schedules.labels', $schedule))
        ->assertOk()
        ->assertSee('Label QR Code Jadwal')
        ->assertSeeInOrder(['Titik Cetak Satu', 'Titik Cetak Dua'])
        ->assertSee('PRM-LABEL-A1')
        ->assertSee('PRM-LABEL-B2')
        ->assertDontSee('Titik Tanpa Barcode')
        ->assertDontSee('Titik Nonaktif')
        ->assertDontSee('PRM-LABEL-C3');
});

test('guests are redirected from schedule labels page', function () {
    [$schedule] = scheduleLabelFixture();

    $this->get(route('patrol-schedules.labels', $schedule))
        ->assertRedirect(route('login'));
});

test('schedule labels page shows empty state when no printable checkpoint exists', function () {
    $user = scheduleLabelUser();

    $area = Area::create([
        'area_name' => 'Indoor Label',
        'area_code' => 'IND-'.uniqid(),
        'patrol_type' => 'indoor',
    ]);

    $schedule = PatrolSchedule::create([
        'schedule_name' => 'Rute Indoor',
        'area_id' => $area->id,
        'round_number' => 1,
        'start_time' => '08:00:00',
        'end_time' => '16:00:00',
        'status' => 'scheduled',
    ]);

    $checkpoint = Checkpoint::create([
        'area_id' => $area->id,
        'checkpoint_name' => 'Titik Indoor',
        'barcode' => null,
        'status' => 'active',
    ]);

    $schedule->checkpoints()->attach($checkpoint->id, ['sequence_number' => 1]);

    $this->actingAs($user)
        ->get(route('patrol-schedules.labels', $schedule))
        ->assertOk()
        ->assertSee('Belum ada label untuk dicetak')
        ->assertDontSee('Titik Indoor');
});
