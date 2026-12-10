<?php

use App\Models\Area;
use App\Models\Checkpoint;
use App\Models\PatrolSchedule;
use App\Models\Role;
use App\Models\Shift;
use App\Models\User;

function areaTestUserWithRole(string $roleName): User
{
    $role = Role::firstOrCreate(
        ['role_name' => $roleName],
        ['description' => $roleName]
    );

    return User::factory()->create(['role_id' => $role->id]);
}

function areaTestArea(string $code, string $name): Area
{
    return Area::create([
        'area_name' => $name,
        'area_code' => $code,
    ]);
}

function areaTestShift(): Shift
{
    return Shift::firstOrCreate(
        ['shift_name' => 'Pagi'],
        ['start_time' => '07:00:00', 'end_time' => '15:00:00', 'status' => 'active']
    );
}

function areaTestSchedule(Area $primaryArea, Shift $shift, string $name): PatrolSchedule
{
    return PatrolSchedule::create([
        'schedule_name' => $name,
        'area_id' => $primaryArea->id,
        'shift_id' => $shift->id,
        'round_number' => 1,
        'start_time' => '08:00:00',
        'end_time' => '12:00:00',
        'status' => 'scheduled',
    ]);
}

test('area count includes non-primary areas selected in a schedule', function () {
    $admin = areaTestUserWithRole('Admin');
    $primary = areaTestArea('AREA-COUNT-A', 'Area Utama Hitung');
    $additional = areaTestArea('AREA-COUNT-B', 'Area Tambahan Hitung');
    $shift = areaTestShift();

    $schedule = areaTestSchedule($primary, $shift, 'Rute Hitung Multi Area');
    $schedule->areas()->sync([$primary->id, $additional->id]);

    $response = $this->actingAs($admin)->get(route('areas.index'))->assertOk();
    $areas = $response->viewData('areas')->getCollection()->keyBy('id');

    expect((int) $areas->get($primary->id)->patrol_schedules_count)->toBe(1)
        ->and((int) $areas->get($additional->id)->patrol_schedules_count)->toBe(1);

    $show = $this->actingAs($admin)->get(route('areas.show', $additional))->assertOk();

    expect((int) $show->viewData('area')->patrol_schedules_count)->toBe(1);
});

test('area count includes areas linked only through schedule checkpoints', function () {
    $admin = areaTestUserWithRole('Admin');
    $primary = areaTestArea('AREA-COUNT-C', 'Area Utama Checkpoint');
    $legacy = areaTestArea('AREA-COUNT-D', 'Area Checkpoint Lama');
    $shift = areaTestShift();

    $schedule = areaTestSchedule($primary, $shift, 'Rute Hitung Checkpoint');
    $schedule->areas()->sync([$primary->id]);

    $checkpoint = Checkpoint::create([
        'area_id' => $legacy->id,
        'checkpoint_name' => 'CP Area Lama',
        'status' => 'active',
    ]);

    $schedule->checkpoints()->attach($checkpoint->id, ['sequence_number' => 1]);

    $response = $this->actingAs($admin)->get(route('areas.index'))->assertOk();
    $areas = $response->viewData('areas')->getCollection()->keyBy('id');

    expect((int) $areas->get($legacy->id)->patrol_schedules_count)->toBe(1);
});

test('area count ignores soft deleted schedules', function () {
    $admin = areaTestUserWithRole('Admin');
    $area = areaTestArea('AREA-COUNT-E', 'Area Jadwal Dihapus');
    $shift = areaTestShift();

    $schedule = areaTestSchedule($area, $shift, 'Rute Dihapus');
    $schedule->areas()->sync([$area->id]);
    $schedule->delete();

    $response = $this->actingAs($admin)->get(route('areas.index'))->assertOk();
    $areas = $response->viewData('areas')->getCollection()->keyBy('id');

    expect((int) $areas->get($area->id)->patrol_schedules_count)->toBe(0);
});
