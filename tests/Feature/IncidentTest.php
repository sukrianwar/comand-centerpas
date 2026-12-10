<?php

use App\Models\Area;
use App\Models\Incident;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;

function incidentTestUserWithRole(string $roleName): User
{
    $role = Role::firstOrCreate(
        ['role_name' => $roleName],
        ['description' => $roleName]
    );

    return User::factory()->create(['role_id' => $role->id]);
}

function incidentTestArea(): Area
{
    return Area::create([
        'area_name' => 'Area Insiden',
        'area_code' => 'AREA-INC',
    ]);
}

function incidentTestReport(User $guard, Area $area, string $title, string $status = 'new'): Incident
{
    return Incident::create([
        'user_id' => $guard->id,
        'area_id' => $area->id,
        'title' => $title,
        'category' => 'kerusakan',
        'description' => 'Deskripsi insiden pengujian.',
        'priority' => 'medium',
        'status' => $status,
        'reported_at' => Carbon::parse('2026-11-19 10:00:00'),
    ]);
}

test('incident page no longer shows status cards, filter, or table column', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 12:00:00'));

    $admin = incidentTestUserWithRole('Admin');
    $guard = incidentTestUserWithRole('Security Guard');
    $area = incidentTestArea();

    incidentTestReport($guard, $area, 'Kerusakan pintu');
    incidentTestReport($guard, $area, 'Lampu mati', 'closed');

    $response = $this->actingAs($admin)
        ->get(route('incidents.index'))
        ->assertOk()
        ->assertSee('Laporan Insiden')
        ->assertSee('Kerusakan pintu')
        ->assertSee('Riwayat Status')
        ->assertDontSee('Total Insiden')
        ->assertDontSee('In Review')
        ->assertDontSee('Follow-up')
        ->assertDontSee('>Status</th>', false)
        ->assertDontSee('name="status"', false)
        ->assertViewMissing('stats');
});

test('incident status query parameter is ignored after filter removal', function () {
    $admin = incidentTestUserWithRole('Admin');
    $guard = incidentTestUserWithRole('Security Guard');
    $area = incidentTestArea();

    incidentTestReport($guard, $area, 'Insiden Baru');
    incidentTestReport($guard, $area, 'Insiden Ditutup', 'closed');

    $response = $this->actingAs($admin)
        ->get(route('incidents.index', ['status' => 'closed']))
        ->assertOk();

    expect($response->viewData('incidents')->total())->toBe(2);
});
