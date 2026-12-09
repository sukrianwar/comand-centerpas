<?php

use App\Models\Area;
use App\Models\Checkpoint;
use App\Models\PatrolLog;
use App\Models\PatrolSchedule;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function patrolPhotoUser(string $roleName): User
{
    $role = Role::firstOrCreate(
        ['role_name' => $roleName],
        ['description' => $roleName]
    );

    return User::factory()->create(['role_id' => $role->id]);
}

function patrolPhotoFiles(int $count): array
{
    return array_map(
        fn (int $index) => UploadedFile::fake()->image("bukti-patroli-{$index}.png", 800, 600),
        range(1, $count)
    );
}

function patrolPhotoSetup(): array
{
    $area = Area::create([
        'area_name' => 'Area Patroli Test',
        'area_code' => 'AREA-PS',
    ]);

    $schedule = PatrolSchedule::create([
        'schedule_name' => 'Rute Malam',
        'area_id' => $area->id,
        'start_time' => '00:00:00',
        'end_time' => '23:59:59',
        'status' => 'ongoing',
    ]);

    $checkpoint = Checkpoint::create([
        'area_id' => $area->id,
        'checkpoint_name' => 'Pos Utama',
        'status' => 'active',
    ]);

    $schedule->checkpoints()->attach($checkpoint->id, ['sequence_number' => 1]);

    return [$schedule, $checkpoint];
}

function patrolPhotoPayload(PatrolSchedule $schedule, Checkpoint $checkpoint, array $overrides = []): array
{
    return array_merge([
        'patrol_schedule_id' => $schedule->id,
        'checkpoint_id' => $checkpoint->id,
        'photos' => patrolPhotoFiles(3),
    ], $overrides);
}

test('scan menyimpan seluruh foto bukti minimal tiga foto', function () {
    Storage::fake('local');

    $guard = patrolPhotoUser('Security Guard');
    [$schedule, $checkpoint] = patrolPhotoSetup();

    $this->actingAs($guard)
        ->post(route('member.patrol.scan'), patrolPhotoPayload($schedule, $checkpoint), [
            'Accept' => 'application/json',
        ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(3, 'photo_urls');

    $log = PatrolLog::with('photos')->firstOrFail();

    expect($log->photos)->toHaveCount(3);
    expect($log->photo_path)->toBe($log->photos->first()->photo_path);

    $this->assertDatabaseCount('patrol_log_photos', 3);

    $log->photos->each(
        fn ($photo) => Storage::disk('local')->assertExists($photo->photo_path)
    );
});

test('scan menolak foto kurang dari tiga', function () {
    Storage::fake('local');

    $guard = patrolPhotoUser('Security Guard');
    [$schedule, $checkpoint] = patrolPhotoSetup();

    $this->actingAs($guard)
        ->post(route('member.patrol.scan'), patrolPhotoPayload($schedule, $checkpoint, [
            'photos' => patrolPhotoFiles(2),
        ]), ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('photos');

    expect(PatrolLog::count())->toBe(0);
    $this->assertDatabaseCount('patrol_log_photos', 0);
});

test('scan menolak foto lebih dari lima', function () {
    Storage::fake('local');

    $guard = patrolPhotoUser('Security Guard');
    [$schedule, $checkpoint] = patrolPhotoSetup();

    $this->actingAs($guard)
        ->post(route('member.patrol.scan'), patrolPhotoPayload($schedule, $checkpoint, [
            'photos' => patrolPhotoFiles(6),
        ]), ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('photos');

    expect(PatrolLog::count())->toBe(0);
    $this->assertDatabaseCount('patrol_log_photos', 0);
});

test('petugas lain tetap tidak bisa scan ulang checkpoint yang sama', function () {
    Storage::fake('local');

    $guardA = patrolPhotoUser('Security Guard');
    $guardB = patrolPhotoUser('Security Guard');
    [$schedule, $checkpoint] = patrolPhotoSetup();

    $this->actingAs($guardA)
        ->post(route('member.patrol.scan'), patrolPhotoPayload($schedule, $checkpoint), [
            'Accept' => 'application/json',
        ])
        ->assertOk();

    $this->actingAs($guardB)
        ->post(route('member.patrol.scan'), patrolPhotoPayload($schedule, $checkpoint), [
            'Accept' => 'application/json',
        ])
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    expect(PatrolLog::count())->toBe(1);
    $this->assertDatabaseCount('patrol_log_photos', 3);
});

test('foto patroli diberi watermark lokasi checkpoint dan timestamp', function () {
    Storage::fake('local');

    $guard = patrolPhotoUser('Security Guard');
    [$schedule, $checkpoint] = patrolPhotoSetup();

    $photos = array_map(function (int $index) {
        $path = tempnam(sys_get_temp_dir(), 'watermark').'.png';
        $image = imagecreatetruecolor(400, 300);
        $white = imagecolorallocate($image, 255, 255, 255);
        imagefilledrectangle($image, 0, 0, 399, 299, $white);
        imagepng($image, $path);
        imagedestroy($image);

        return new UploadedFile($path, "bukti-patroli-{$index}.png", 'image/png', null, true);
    }, range(1, 3));

    $this->actingAs($guard)
        ->post(route('member.patrol.scan'), patrolPhotoPayload($schedule, $checkpoint, [
            'photos' => $photos,
        ]), ['Accept' => 'application/json'])
        ->assertOk();

    $photo = PatrolLog::firstOrFail()->photos()->firstOrFail();
    $storedPath = Storage::disk('local')->path($photo->photo_path);
    $watermarked = imagecreatefrompng($storedPath);
    $pixel = imagecolorat($watermarked, imagesx($watermarked) - 10, imagesy($watermarked) - 10);
    $rgb = imagecolorsforindex($watermarked, $pixel);
    imagedestroy($watermarked);

    expect($rgb['red'])->toBeLessThan(160)
        ->and($rgb['green'])->toBeLessThan(160)
        ->and($rgb['blue'])->toBeLessThan(160);
});
