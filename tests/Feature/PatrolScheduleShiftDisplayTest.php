<?php

use App\Models\Area;
use App\Models\PatrolSchedule;
use App\Models\Role;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;

function shiftDisplayUser(string $roleName): User
{
    $role = Role::firstOrCreate(
        ['role_name' => $roleName],
        ['description' => $roleName]
    );

    return User::factory()->create(['role_id' => $role->id]);
}

function shiftDisplaySchedule(string $status): PatrolSchedule
{
    $area = Area::create([
        'area_name' => 'Area Shift',
        'area_code' => 'SHIFT-'.uniqid(),
        'patrol_type' => 'indoor',
    ]);

    $shift = Shift::create([
        'shift_name' => 'Pagi',
        'shift_code' => 'SFT-'.uniqid(),
        'start_time' => '07:00:00',
        'end_time' => '15:00:00',
        'status' => 'active',
    ]);

    return PatrolSchedule::create([
        'schedule_name' => 'Jadwal Uji Shift',
        'area_id' => $area->id,
        'shift_id' => $shift->id,
        'round_number' => 1,
        'start_time' => '07:00:00',
        'end_time' => '15:00:00',
        'status' => $status,
    ]);
}

test('patrol schedule list shows the master shift instead of the legacy column', function () {
    $admin = shiftDisplayUser('Admin');
    shiftDisplaySchedule('scheduled');

    $this->actingAs($admin)
        ->get(route('patrol-schedules.index'))
        ->assertOk()
        ->assertSee('Pagi');
});

test('member dashboard badge shows the master shift name', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-16 09:00:00'));

    $guard = shiftDisplayUser('Security Guard');
    shiftDisplaySchedule('ongoing');

    $this->actingAs($guard)
        ->get(route('member.dashboard'))
        ->assertOk()
        ->assertSee('Shift Pagi');
});
