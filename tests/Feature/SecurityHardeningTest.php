<?php

use App\Models\Area;
use App\Models\Checkpoint;
use App\Models\FileStorage;
use App\Models\Incident;
use App\Models\PatrolLog;
use App\Models\PatrolSchedule;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

function securityTestUser(string $roleName): User
{
    $role = Role::firstOrCreate(
        ['role_name' => $roleName],
        ['description' => $roleName]
    );

    return User::factory()->create(['role_id' => $role->id]);
}

function securityTestPatrolLog(User $owner, Area $area, string $photoPath): PatrolLog
{
    $checkpoint = Checkpoint::create([
        'area_id' => $area->id,
        'checkpoint_name' => 'CP Security',
        'status' => 'active',
    ]);

    $schedule = PatrolSchedule::create([
        'schedule_name' => 'Rute Security',
        'area_id' => $area->id,
        'round_number' => 1,
        'start_time' => '08:00:00',
        'end_time' => '12:00:00',
        'status' => 'scheduled',
    ]);

    return PatrolLog::create([
        'patrol_schedule_id' => $schedule->id,
        'checkpoint_id' => $checkpoint->id,
        'user_id' => $owner->id,
        'scanned_at' => Carbon::parse('2026-11-19 09:00:00'),
        'photo_path' => $photoPath,
        'status' => 'on_time',
    ]);
}

test('custom roles are denied from command center by default', function () {
    $auditor = securityTestUser('Auditor');

    $this->actingAs($auditor)->get('/dashboard')->assertForbidden();
    $this->actingAs($auditor)->get('/areas')->assertForbidden();
    $this->actingAs($auditor)->get('/incidents')->assertForbidden();
    $this->actingAs($auditor)->get('/member')->assertForbidden();
});

test('security headers are present on web responses', function () {
    $this->get('/login')
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});

test('patrol evidence is private and only accessible to owner or command center', function () {
    Storage::fake('local');

    $owner = securityTestUser('Security Guard');
    $otherGuard = securityTestUser('Security Guard');
    $admin = securityTestUser('Admin');
    $area = Area::create(['area_name' => 'Area Security', 'area_code' => 'SEC-01']);
    $path = 'patrol-photos/secure-proof.jpg';
    Storage::disk('local')->put($path, 'patrol-evidence');
    $log = securityTestPatrolLog($owner, $area, $path);

    $this->get(route('media.patrol-log', [$log, 0]))->assertRedirect(route('login'));
    $this->actingAs($otherGuard)->get(route('media.patrol-log', [$log, 0]))->assertForbidden();
    $this->actingAs($owner)->get(route('media.patrol-log', [$log, 0]))->assertOk();
    $this->actingAs($admin)->get(route('media.patrol-log', [$log, 0]))->assertOk();
});

test('incident evidence is private and only accessible to reporter or command center', function () {
    Storage::fake('local');

    $reporter = securityTestUser('Security Guard');
    $otherGuard = securityTestUser('Security Guard');
    $admin = securityTestUser('Admin');
    $area = Area::create(['area_name' => 'Area Incident', 'area_code' => 'INC-01']);
    $path = 'incident-photos/secure-incident.jpg';
    Storage::disk('local')->put($path, 'incident-evidence');

    $incident = Incident::create([
        'user_id' => $reporter->id,
        'area_id' => $area->id,
        'title' => 'Insiden Security',
        'category' => 'lainnya',
        'description' => 'Bukti privat',
        'photo' => $path,
        'priority' => 'medium',
        'status' => 'new',
        'reported_at' => now(),
    ]);

    $this->get(route('media.incident', $incident))->assertRedirect(route('login'));
    $this->actingAs($otherGuard)->get(route('media.incident', $incident))->assertForbidden();
    $this->actingAs($reporter)->get(route('media.incident', $incident))->assertOk();
    $this->actingAs($admin)->get(route('media.incident', $incident))->assertOk();
});

test('incident evidence supports multiple photos with private index access', function () {
    Storage::fake('local');

    $reporter = securityTestUser('Security Guard');
    $otherGuard = securityTestUser('Security Guard');
    $admin = securityTestUser('Admin');
    $area = Area::create(['area_name' => 'Area Incident Multi', 'area_code' => 'INC-02']);

    $paths = ['incident-photos/secure-1.jpg', 'incident-photos/secure-2.jpg'];

    foreach ($paths as $path) {
        Storage::disk('local')->put($path, 'incident-evidence');
    }

    $incident = Incident::create([
        'user_id' => $reporter->id,
        'area_id' => $area->id,
        'title' => 'Insiden Multi Foto',
        'category' => 'lainnya',
        'description' => 'Bukti privat multi foto',
        'photo' => $paths[0],
        'priority' => 'medium',
        'status' => 'new',
        'reported_at' => now(),
    ]);

    foreach ($paths as $path) {
        FileStorage::create([
            'file_name' => basename($path),
            'file_path' => $path,
            'file_type' => 'photo',
            'reference_table' => 'incidents',
            'reference_id' => $incident->id,
            'uploaded_by' => $reporter->id,
        ]);
    }

    $this->get(route('media.incident', [$incident, 1]))->assertRedirect(route('login'));
    $this->actingAs($otherGuard)->get(route('media.incident', [$incident, 1]))->assertForbidden();
    $this->actingAs($reporter)->get(route('media.incident', [$incident, 1]))->assertOk();
    $this->actingAs($admin)->get(route('media.incident', [$incident, 1]))->assertOk();
    $this->actingAs($reporter)->get(route('media.incident', [$incident, 9]))->assertNotFound();
});

test('incident submissions are rate limited', function () {
    $guard = securityTestUser('Security Guard');

    foreach (range(1, 5) as $attempt) {
        $this->actingAs($guard)
            ->postJson('/member/incidents', [])
            ->assertStatus(422);
    }

    $this->actingAs($guard)
        ->postJson('/member/incidents', [])
        ->assertStatus(429);
});
