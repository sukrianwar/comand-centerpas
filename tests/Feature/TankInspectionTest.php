<?php

use App\Mail\TankInspectionApprovalMail;
use App\Models\FileStorage;
use App\Models\InspectionChecklistItem;
use App\Models\Role;
use App\Models\TankInspection;
use App\Models\TankInspectionSetting;
use App\Models\User;
use App\Support\PhoneNumber;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;

function tankInspectionTestUser(string $roleName): User
{
    $role = Role::firstOrCreate(
        ['role_name' => $roleName],
        ['description' => $roleName]
    );

    return User::factory()->create([
        'role_id' => $role->id,
        'phone' => null,
    ]);
}

function tankInspectionTestItems(int $count = 2): Collection
{
    return collect(range(1, $count))->map(fn (int $index) => InspectionChecklistItem::create([
        'name' => 'Item Pengecekan '.$index,
        'description' => 'Deskripsi item '.$index,
        'sort_order' => $index,
        'is_active' => true,
    ]));
}

function tankInspectionTestPayload(Collection $items, array $overrides = []): array
{
    return array_merge([
        'plate_number' => 'B 1234 XYZ',
        'driver_name' => 'Budi Santoso',
        'company' => 'PT Maju Bersama',
        'notes' => 'Kondisi kendaraan aman.',
        'answers' => $items->map(fn (InspectionChecklistItem $item) => [
            'checklist_item_id' => $item->id,
            'result' => 'ok',
            'notes' => null,
            'photos' => [
                UploadedFile::fake()->image('dokumentasi-'.$item->id.'.png', 800, 600),
            ],
        ])->values()->all(),
    ], $overrides);
}

function tankInspectionTestRecord(User $guard, array $overrides = []): TankInspection
{
    return TankInspection::create(array_merge([
        'user_id' => $guard->id,
        'plate_number' => 'B 1234 XYZ',
        'driver_name' => 'Budi Santoso',
        'company' => 'PT Maju Bersama',
        'status' => 'pending',
        'inspected_at' => Carbon::parse('2026-12-16 09:00:00'),
    ], $overrides));
}

function tankInspectionTestSignedUrl(string $routeName, TankInspection $inspection, string $action, string $email = 'approver@example.com', ?CarbonInterface $expires = null): string
{
    return URL::temporarySignedRoute(
        $routeName,
        $expires ?? now()->addHour(),
        [
            'tankInspection' => $inspection->id,
            'action' => $action,
            'email' => $email,
        ]
    );
}

test('security guard can submit tank inspection with checklist, photos, and approval email', function () {
    Storage::fake('local');
    Mail::fake();
    config(['tank_inspection.approval_emails' => ['approver@example.com']]);

    $guard = tankInspectionTestUser('Security Guard');
    $items = tankInspectionTestItems(2);

    $response = $this->actingAs($guard)
        ->post(route('member.tank-inspections.store'), tankInspectionTestPayload($items, [
            'answers' => [
                [
                    'checklist_item_id' => $items[0]->id,
                    'result' => 'ok',
                    'notes' => null,
                    'photos' => [
                        UploadedFile::fake()->image('dokumentasi-1a.png', 800, 600),
                        UploadedFile::fake()->image('dokumentasi-1b.png', 800, 600),
                    ],
                ],
                [
                    'checklist_item_id' => $items[1]->id,
                    'result' => 'not_ok',
                    'notes' => 'Katup agak longgar',
                    'photos' => [
                        UploadedFile::fake()->image('dokumentasi-2.png', 800, 600),
                    ],
                ],
            ],
        ]));

    $response->assertRedirect(route('member.tank-inspections.index'));

    $inspection = TankInspection::firstOrFail();
    $inspection->load('answers.photos');

    expect($inspection->user_id)->toBe($guard->id)
        ->and($inspection->plate_number)->toBe('B 1234 XYZ')
        ->and($inspection->driver_name)->toBe('Budi Santoso')
        ->and($inspection->status)->toBe('pending')
        ->and($inspection->inspected_at)->not->toBeNull()
        ->and($inspection->answers)->toHaveCount(2)
        ->and($inspection->answers->first()->item_name)->toBe('Item Pengecekan 1')
        ->and($inspection->answers->last()->result)->toBe('not_ok')
        ->and($inspection->answers->last()->notes)->toBe('Katup agak longgar')
        ->and($inspection->answers->first()->photos)->toHaveCount(2)
        ->and($inspection->answers->last()->photos)->toHaveCount(1);

    $answerPhotos = $inspection->answers->flatMap->photos;

    expect($answerPhotos)->toHaveCount(3);

    $answerPhotos->each(function (FileStorage $photo) use ($guard) {
        Storage::disk('local')->assertExists($photo->file_path);
        expect($photo->reference_table)->toBe('tank_inspection_answers')
            ->and($photo->uploaded_by)->toBe($guard->id);
    });

    $this->assertDatabaseHas('file_storage', [
        'reference_table' => 'tank_inspection_answers',
        'reference_id' => $inspection->answers->first()->id,
        'file_type' => 'photo',
        'uploaded_by' => $guard->id,
    ]);

    $this->assertDatabaseMissing('file_storage', [
        'reference_table' => 'tank_inspections',
    ]);

    Mail::assertQueued(TankInspectionApprovalMail::class, function (TankInspectionApprovalMail $mail) use ($inspection) {
        return $mail->hasTo('approver@example.com')
            && $mail->inspection->is($inspection);
    });
});

test('tank inspection submission requires all active checklist items and a photo per item', function () {
    Storage::fake('local');
    Mail::fake();
    config(['tank_inspection.approval_emails' => ['approver@example.com']]);

    $guard = tankInspectionTestUser('Security Guard');
    $items = tankInspectionTestItems(2);

    $missingAnswer = tankInspectionTestPayload($items, [
        'answers' => [
            [
                'checklist_item_id' => $items[0]->id,
                'result' => 'ok',
                'photos' => [UploadedFile::fake()->image('dokumentasi-1.png', 800, 600)],
            ],
        ],
    ]);

    $this->actingAs($guard)
        ->post(route('member.tank-inspections.store'), $missingAnswer)
        ->assertSessionHasErrors('answers');

    $answersWithoutPhoto = $items->map(fn (InspectionChecklistItem $item) => [
        'checklist_item_id' => $item->id,
        'result' => 'ok',
        'notes' => null,
    ])->values()->all();

    $this->actingAs($guard)
        ->post(route('member.tank-inspections.store'), tankInspectionTestPayload($items, [
            'answers' => $answersWithoutPhoto,
        ]))
        ->assertSessionHasErrors(['answers.0.photos', 'answers.1.photos']);

    $tooManyPhotos = $items->map(fn (InspectionChecklistItem $item, int $index) => [
        'checklist_item_id' => $item->id,
        'result' => 'ok',
        'notes' => null,
        'photos' => array_map(
            fn (int $photoIndex) => UploadedFile::fake()->image("dokumentasi-{$index}-{$photoIndex}.png", 800, 600),
            $index === 0 ? range(1, 7) : range(1, 1)
        ),
    ])->values()->all();

    $this->actingAs($guard)
        ->post(route('member.tank-inspections.store'), tankInspectionTestPayload($items, [
            'answers' => $tooManyPhotos,
        ]))
        ->assertSessionHasErrors('answers.0.photos');

    expect(TankInspection::count())->toBe(0);
    Mail::assertNothingQueued();
});

test('tank inspection form removes product and seal fields and uses compressed per-item photo uploads', function () {
    $guard = tankInspectionTestUser('Security Guard');
    tankInspectionTestItems(1);

    $this->actingAs($guard)
        ->get(route('member.tank-inspections.create'))
        ->assertOk()
        ->assertSee('Foto Dokumentasi')
        ->assertSee('compressImage', false)
        ->assertSee('answers[0][photos][]', false)
        ->assertSee('name="answers[0][photos][]"', false)
        ->assertSee('capture="environment" multiple', false)
        ->assertSee('Wajib 1–6 foto dokumentasi', false)
        ->assertSee('Maksimal 6 foto dokumentasi per item.', false)
        ->assertSee('handleSubmit($event)', false)
        ->assertSee('Foto dokumentasi wajib diunggah.', false)
        ->assertSee('tankInspectionForm(1)', false)
        ->assertDontSee('name="answers[0][photo]"', false)
        ->assertSee('relative cursor-pointer', false)
        ->assertSee('peer absolute inset-0', false)
        ->assertSee('main.scrollTo', false)
        ->assertDontSee('peer sr-only', false)
        ->assertDontSee('accept="image/jpeg,image/png,image/webp" capture="environment" required', false)
        ->assertDontSee('Jenis Produk')
        ->assertDontSee('Nomor Segel')
        ->assertDontSee('Foto Pengecekan');
});

test('tank inspection offline sync is idempotent and accepts up to six photos', function () {
    Storage::fake('local');
    Mail::fake();
    config(['tank_inspection.approval_emails' => ['approver@example.com']]);
    Carbon::setTestNow(Carbon::parse('2026-12-16 12:00:00'));

    $guard = tankInspectionTestUser('Security Guard');
    $items = tankInspectionTestItems(1);
    $uuid = (string) Str::uuid();

    $makePayload = fn () => tankInspectionTestPayload($items, [
        'client_uuid' => $uuid,
        'inspected_at' => '2026-12-16 09:15:00',
        'answers' => [[
            'checklist_item_id' => $items[0]->id,
            'result' => 'ok',
            'notes' => null,
            'photos' => array_map(
                fn (int $photoIndex) => UploadedFile::fake()->image("offline-{$photoIndex}.png", 400, 300),
                range(1, 6)
            ),
        ]],
    ]);

    $this->actingAs($guard)
        ->post(route('member.tank-inspections.sync'), $makePayload(), ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('inspection.code', '#TNK-0001');

    $this->actingAs($guard)
        ->post(route('member.tank-inspections.sync'), $makePayload(), ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('success', true);

    $inspection = TankInspection::firstOrFail();

    expect(TankInspection::count())->toBe(1)
        ->and($inspection->client_uuid)->toBe($uuid)
        ->and($inspection->inspected_at->toDateTimeString())->toBe('2026-12-16 09:15:00')
        ->and($inspection->synced_at)->not->toBeNull()
        ->and($inspection->answers()->first()->photos()->count())->toBe(6);

    $this->assertDatabaseCount('file_storage', 6);
    Mail::assertQueued(TankInspectionApprovalMail::class, 1);
});

test('tank inspection index renders offline queue support', function () {
    $guard = tankInspectionTestUser('Security Guard');

    $this->actingAs($guard)
        ->get(route('member.tank-inspections.index'))
        ->assertOk()
        ->assertSee('tankInspectionIndex()', false)
        ->assertSee('Menunggu sinkronisasi')
        ->assertSee('Mode offline', false);
});

test('approver can approve via signed email link without login', function () {
    Storage::fake('local');
    config(['tank_inspection.approval_emails' => ['approver@example.com']]);

    $guard = tankInspectionTestUser('Security Guard');
    $inspection = tankInspectionTestRecord($guard);
    $answer = $inspection->answers()->create([
        'item_name' => 'Kondisi fisik tangki',
        'result' => 'ok',
    ]);

    Storage::disk('local')->put('tank-inspection-answer-photos/approval.png', 'dummy');
    Storage::disk('local')->put('tank-inspection-answer-photos/approval-2.png', 'dummy');
    FileStorage::create([
        'file_name' => 'approval.png',
        'file_path' => 'tank-inspection-answer-photos/approval.png',
        'file_type' => 'photo',
        'file_size' => 1,
        'uploaded_by' => $guard->id,
        'reference_table' => 'tank_inspection_answers',
        'reference_id' => $answer->id,
    ]);
    FileStorage::create([
        'file_name' => 'approval-2.png',
        'file_path' => 'tank-inspection-answer-photos/approval-2.png',
        'file_type' => 'photo',
        'file_size' => 1,
        'uploaded_by' => $guard->id,
        'reference_table' => 'tank_inspection_answers',
        'reference_id' => $answer->id,
    ]);

    $confirmUrl = tankInspectionTestSignedUrl('tank-inspections.approval.confirm', $inspection, 'approve');

    $this->get($confirmUrl)
        ->assertOk()
        ->assertSee('B 1234 XYZ')
        ->assertSee('Kondisi fisik tangki')
        ->assertSee('Dokumentasi Kondisi fisik tangki 1')
        ->assertSee('Dokumentasi Kondisi fisik tangki 2')
        ->assertSee('Setujui Pengecekan');

    $emailHtml = (new TankInspectionApprovalMail($inspection, 'approver@example.com'))->render();

    expect($emailHtml)
        ->toContain('Lihat Foto 1')
        ->toContain('Lihat Foto 2');

    $processUrl = tankInspectionTestSignedUrl('tank-inspections.approval.process', $inspection, 'approve');

    $this->post($processUrl, ['approval_notes' => 'Dokumen dan kendaraan sesuai.'])
        ->assertRedirect();

    $inspection->refresh();

    expect($inspection->status)->toBe('approved')
        ->and($inspection->approval_email)->toBe('approver@example.com')
        ->and($inspection->approval_notes)->toBe('Dokumen dan kendaraan sesuai.')
        ->and($inspection->approved_at)->not->toBeNull();
});

test('rejecting via signed link requires notes and stores rejected status', function () {
    config(['tank_inspection.approval_emails' => ['approver@example.com']]);

    $guard = tankInspectionTestUser('Security Guard');
    $inspection = tankInspectionTestRecord($guard);

    $rejectUrl = tankInspectionTestSignedUrl('tank-inspections.approval.process', $inspection, 'reject');

    $this->post($rejectUrl, [])
        ->assertSessionHasErrors('approval_notes');

    expect($inspection->refresh()->status)->toBe('pending');

    $this->post($rejectUrl, ['approval_notes' => 'Segel tidak sesuai.'])
        ->assertRedirect();

    $inspection->refresh();

    expect($inspection->status)->toBe('rejected')
        ->and($inspection->approval_email)->toBe('approver@example.com')
        ->and($inspection->approval_notes)->toBe('Segel tidak sesuai.');
});

test('approval link rejects invalid approver email, invalid signature, and duplicate processing', function () {
    config(['tank_inspection.approval_emails' => ['approver@example.com']]);

    $guard = tankInspectionTestUser('Security Guard');
    $inspection = tankInspectionTestRecord($guard);

    $unlistedEmailUrl = tankInspectionTestSignedUrl(
        'tank-inspections.approval.confirm',
        $inspection,
        'approve',
        'other@example.com'
    );

    $this->get($unlistedEmailUrl)->assertForbidden();

    $this->get(route('tank-inspections.approval.confirm', [
        'tankInspection' => $inspection->id,
        'action' => 'approve',
        'email' => 'approver@example.com',
    ]))->assertForbidden();

    $processUrl = tankInspectionTestSignedUrl('tank-inspections.approval.process', $inspection, 'approve');

    $this->post($processUrl, ['approval_notes' => 'Disetujui.'])->assertRedirect();
    $this->post($processUrl, ['approval_notes' => 'Perubahan kedua.'])->assertRedirect();

    $inspection->refresh();

    expect($inspection->status)->toBe('approved')
        ->and($inspection->approval_notes)->toBe('Disetujui.');
});

test('command center can view, filter, and export tank inspections', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00'));

    $admin = tankInspectionTestUser('Admin');
    $guard = tankInspectionTestUser('Security Guard');
    $inspection = tankInspectionTestRecord($guard);
    $inspection->answers()->create([
        'item_name' => 'Kondisi fisik tangki',
        'result' => 'ok',
    ]);

    $this->actingAs($admin)
        ->get(route('tank-inspections.index', ['search' => 'B 1234', 'status' => 'pending']))
        ->assertOk()
        ->assertSee('Pengecekan Mobil Tangki')
        ->assertSee('B 1234 XYZ')
        ->assertSee('Budi Santoso');

    $response = $this->actingAs($admin)
        ->get(route('tank-inspections.export'))
        ->assertOk();

    $response->assertHeader(
        'content-type',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
    );

    $reader = new XlsxReader;
    $spreadsheet = $reader->load($response->baseResponse->getFile()->getPathname());

    expect($spreadsheet->getSheetByName('Pengecekan Tangki'))->not->toBeNull()
        ->and($spreadsheet->getSheetByName('Detail Checklist'))->not->toBeNull();
});

test('security guard cannot access command center tank inspection pages', function () {
    $guard = tankInspectionTestUser('Security Guard');

    $this->actingAs($guard)
        ->get(route('tank-inspections.index'))
        ->assertRedirect(route('member.dashboard'));

    $this->actingAs($guard)
        ->get(route('checklist-items.index'))
        ->assertRedirect(route('member.dashboard'));
});

test('command center admin can manage inspection checklist items', function () {
    $admin = tankInspectionTestUser('Admin');

    $this->actingAs($admin)
        ->post(route('checklist-items.store'), [
            'name' => 'Pemeriksaan Rem',
            'description' => 'Pastikan sistem rem berfungsi.',
            'sort_order' => 9,
            'is_active' => '1',
        ])
        ->assertRedirect(route('checklist-items.index'));

    $item = InspectionChecklistItem::where('name', 'Pemeriksaan Rem')->firstOrFail();

    expect($item->is_active)->toBeTrue()
        ->and($item->sort_order)->toBe(9);

    $this->actingAs($admin)
        ->put(route('checklist-items.update', $item), [
            'name' => 'Pemeriksaan Sistem Rem',
            'description' => 'Diperbarui.',
            'sort_order' => 10,
            'is_active' => '0',
        ])
        ->assertRedirect(route('checklist-items.index'));

    $item->refresh();

    expect($item->name)->toBe('Pemeriksaan Sistem Rem')
        ->and($item->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->patch(route('checklist-items.toggle-status', $item))
        ->assertRedirect();

    expect($item->refresh()->is_active)->toBeTrue();

    $this->actingAs($admin)
        ->delete(route('checklist-items.destroy', $item))
        ->assertRedirect();

    $this->assertSoftDeleted('inspection_checklist_items', ['id' => $item->id]);
});

test('tank inspection item documentation photos are accessible to owner and command center only', function () {
    Storage::fake('local');

    $guard = tankInspectionTestUser('Security Guard');
    $otherGuard = tankInspectionTestUser('Security Guard');
    $admin = tankInspectionTestUser('Admin');
    $inspection = tankInspectionTestRecord($guard);
    $answer = $inspection->answers()->create([
        'item_name' => 'Kondisi fisik tangki',
        'result' => 'ok',
    ]);

    Storage::disk('local')->put('tank-inspection-answer-photos/test.png', 'dummy');
    FileStorage::create([
        'file_name' => 'test.png',
        'file_path' => 'tank-inspection-answer-photos/test.png',
        'file_type' => 'photo',
        'file_size' => 1,
        'uploaded_by' => $guard->id,
        'reference_table' => 'tank_inspection_answers',
        'reference_id' => $answer->id,
    ]);

    $this->actingAs($guard)
        ->get(route('media.tank-inspection-answer', [$answer, 0]))
        ->assertOk();

    $this->actingAs($otherGuard)
        ->get(route('media.tank-inspection-answer', [$answer, 0]))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('media.tank-inspection-answer', [$answer, 0]))
        ->assertOk();

    $signedUrl = URL::temporarySignedRoute('media.tank-inspection-answer.signed', now()->addHour(), [
        'answer' => $answer->id,
        'index' => 0,
    ]);

    auth()->logout();

    $this->get($signedUrl)->assertOk();
});

test('phone numbers are normalized to indonesian whatsapp format', function () {
    expect(PhoneNumber::normalize('0812-3456-7890'))->toBe('6281234567890')
        ->and(PhoneNumber::normalize('+62 812 3456 7890'))->toBe('6281234567890')
        ->and(PhoneNumber::normalize('6281234567890'))->toBe('6281234567890')
        ->and(PhoneNumber::normalize('81234567890'))->toBe('6281234567890')
        ->and(PhoneNumber::normalize('+1 555 123 4567'))->toBeNull()
        ->and(PhoneNumber::normalize('12345'))->toBeNull()
        ->and(PhoneNumber::normalize(''))->toBeNull()
        ->and(PhoneNumber::normalize(null))->toBeNull();
});

test('submit tank inspection sends whatsapp notification to configured and authorized approver numbers', function () {
    Storage::fake('local');
    Mail::fake();
    Http::fake([
        'api.fonnte.com/*' => Http::response(['status' => true, 'detail' => 'success! message in queue']),
    ]);

    config([
        'tank_inspection.approval_emails' => ['approver@example.com'],
        'tank_inspection.approval_wa_numbers' => ['081111111111', '6281111111111'],
        'services.fonnte.token' => 'test-fonnte-token',
        'services.fonnte.url' => 'https://api.fonnte.com/send',
    ]);

    $guard = tankInspectionTestUser('Security Guard');
    $supervisor = tankInspectionTestUser('Supervisor');
    $supervisor->update(['phone' => '082222222222']);

    $otherGuard = tankInspectionTestUser('Security Guard');
    $otherGuard->update(['phone' => '083333333333']);

    $items = tankInspectionTestItems(1);

    $response = $this->actingAs($guard)
        ->post(route('member.tank-inspections.store'), tankInspectionTestPayload($items));

    $response->assertRedirect(route('member.tank-inspections.index'))
        ->assertSessionHas('success');

    $inspection = TankInspection::firstOrFail();

    Http::assertSentCount(2);

    Http::assertSent(function (HttpClientRequest $request) use ($inspection) {
        return $request->url() === 'https://api.fonnte.com/send'
            && $request->hasHeader('Authorization', 'test-fonnte-token')
            && $request['target'] === '6281111111111'
            && str_contains($request['message'], 'Pengecekan Mobil Tangki')
            && str_contains($request['message'], $inspection->code())
            && str_contains($request['message'], 'B 1234 XYZ')
            && str_contains($request['message'], 'approval melalui email');
    });

    Http::assertSent(fn (HttpClientRequest $request) => $request['target'] === '6282222222222');

    Http::assertNotSent(fn (HttpClientRequest $request) => $request['target'] === '6283333333333');
});

test('resend approval sends email and whatsapp notification', function () {
    Mail::fake();
    Http::fake([
        'api.fonnte.com/*' => Http::response(['status' => true, 'detail' => 'success! message in queue']),
    ]);

    config([
        'tank_inspection.approval_emails' => ['approver@example.com'],
        'tank_inspection.approval_wa_numbers' => ['081111111111'],
        'services.fonnte.token' => 'test-fonnte-token',
        'services.fonnte.url' => 'https://api.fonnte.com/send',
    ]);

    $admin = tankInspectionTestUser('Admin');
    $guard = tankInspectionTestUser('Security Guard');
    $inspection = tankInspectionTestRecord($guard);
    $inspection->answers()->create([
        'item_name' => 'Kondisi fisik tangki',
        'result' => 'ok',
    ]);

    $this->actingAs($admin)
        ->post(route('tank-inspections.resend-approval', $inspection))
        ->assertRedirect(route('tank-inspections.index'))
        ->assertSessionHas('success');

    Mail::assertQueued(TankInspectionApprovalMail::class, 1);
    Http::assertSentCount(1);
    Http::assertSent(fn (HttpClientRequest $request) => $request['target'] === '6281111111111'
        && str_contains($request['message'], $inspection->code()));
});

test('whatsapp failure does not block saving the inspection and returns warning', function () {
    Storage::fake('local');
    Mail::fake();
    Http::fake([
        'api.fonnte.com/*' => Http::response(['status' => false, 'reason' => 'insufficient quota'], 200),
    ]);

    config([
        'tank_inspection.approval_emails' => ['approver@example.com'],
        'tank_inspection.approval_wa_numbers' => ['081111111111'],
        'services.fonnte.token' => 'test-fonnte-token',
        'services.fonnte.url' => 'https://api.fonnte.com/send',
    ]);

    $guard = tankInspectionTestUser('Security Guard');
    $items = tankInspectionTestItems(1);

    $response = $this->actingAs($guard)
        ->post(route('member.tank-inspections.store'), tankInspectionTestPayload($items));

    $response->assertRedirect(route('member.tank-inspections.index'))
        ->assertSessionHas('warning');

    expect(TankInspection::count())->toBe(1);
    Mail::assertQueued(TankInspectionApprovalMail::class, 1);
    Http::assertSentCount(1);
});

test('whatsapp notification is skipped when fonnte token is empty and warns user', function () {
    Storage::fake('local');
    Mail::fake();
    Http::fake();

    config([
        'tank_inspection.approval_emails' => ['approver@example.com'],
        'tank_inspection.approval_wa_numbers' => ['081111111111'],
        'services.fonnte.token' => '',
    ]);

    $guard = tankInspectionTestUser('Security Guard');
    $items = tankInspectionTestItems(1);

    $response = $this->actingAs($guard)
        ->post(route('member.tank-inspections.store'), tankInspectionTestPayload($items));

    $response->assertRedirect(route('member.tank-inspections.index'))
        ->assertSessionHas('warning');

    expect(session('warning'))->toContain('Token Fonnte');
    expect(TankInspection::count())->toBe(1);
    Http::assertNothingSent();
});

test('no public webhook route is registered', function () {
    expect(Route::has('webhooks.fonnte'))->toBeFalse();

    $hasWebhookRoute = collect(Route::getRoutes())->contains(
        fn ($route) => str_contains($route->uri(), 'webhook')
    );

    expect($hasWebhookRoute)->toBeFalse();
});

test('command center can toggle email and whatsapp notification settings independently', function () {
    $admin = tankInspectionTestUser('Admin');

    $this->actingAs($admin)
        ->get(route('tank-inspections.index'))
        ->assertOk()
        ->assertSee('Notifikasi Approval')
        ->assertSee('Email: Aktif')
        ->assertSee('WhatsApp: Aktif');

    $this->actingAs($admin)
        ->from(route('tank-inspections.index'))
        ->patch(route('tank-inspections.settings.toggle', 'email'))
        ->assertRedirect(route('tank-inspections.index'))
        ->assertSessionHas('success');

    $settings = TankInspectionSetting::current();

    expect($settings->email_enabled)->toBeFalse()
        ->and($settings->wa_enabled)->toBeTrue();

    $this->actingAs($admin)
        ->from(route('tank-inspections.index'))
        ->patch(route('tank-inspections.settings.toggle', 'whatsapp'))
        ->assertRedirect(route('tank-inspections.index'));

    $settings->refresh();

    expect($settings->email_enabled)->toBeFalse()
        ->and($settings->wa_enabled)->toBeFalse();

    $this->actingAs($admin)
        ->from(route('tank-inspections.index'))
        ->patch(route('tank-inspections.settings.toggle', 'email'))
        ->assertRedirect(route('tank-inspections.index'));

    expect($settings->refresh()->email_enabled)->toBeTrue();

    $guard = tankInspectionTestUser('Security Guard');

    $this->actingAs($guard)
        ->patch(route('tank-inspections.settings.toggle', 'whatsapp'))
        ->assertRedirect(route('member.dashboard'));

    expect($settings->refresh()->wa_enabled)->toBeFalse();
});

test('submit tank inspection respects disabled notification channels', function () {
    Storage::fake('local');
    Mail::fake();
    Http::fake([
        'api.fonnte.com/*' => Http::response(['status' => true, 'detail' => 'success! message in queue']),
    ]);

    config([
        'tank_inspection.approval_emails' => ['approver@example.com'],
        'tank_inspection.approval_wa_numbers' => ['081111111111'],
        'services.fonnte.token' => 'test-fonnte-token',
        'services.fonnte.url' => 'https://api.fonnte.com/send',
    ]);

    $guard = tankInspectionTestUser('Security Guard');
    $items = tankInspectionTestItems(1);

    TankInspectionSetting::current()->update([
        'email_enabled' => false,
        'wa_enabled' => true,
    ]);

    $this->actingAs($guard)
        ->post(route('member.tank-inspections.store'), tankInspectionTestPayload($items))
        ->assertRedirect(route('member.tank-inspections.index'))
        ->assertSessionHas('success');

    Mail::assertNothingQueued();
    Http::assertSentCount(1);

    TankInspectionSetting::current()->update([
        'email_enabled' => true,
        'wa_enabled' => false,
    ]);

    $this->actingAs($guard)
        ->post(route('member.tank-inspections.store'), tankInspectionTestPayload($items))
        ->assertRedirect(route('member.tank-inspections.index'))
        ->assertSessionHas('success');

    Mail::assertQueued(TankInspectionApprovalMail::class, 1);
    Http::assertSentCount(1);

    TankInspectionSetting::current()->update([
        'email_enabled' => false,
        'wa_enabled' => false,
    ]);

    $this->actingAs($guard)
        ->post(route('member.tank-inspections.store'), tankInspectionTestPayload($items))
        ->assertRedirect(route('member.tank-inspections.index'))
        ->assertSessionHas('success');

    Mail::assertQueued(TankInspectionApprovalMail::class, 1);
    Http::assertSentCount(1);
});

test('resend approval respects disabled notification channels', function () {
    Mail::fake();
    Http::fake([
        'api.fonnte.com/*' => Http::response(['status' => true, 'detail' => 'success! message in queue']),
    ]);

    config([
        'tank_inspection.approval_emails' => ['approver@example.com'],
        'tank_inspection.approval_wa_numbers' => ['081111111111'],
        'services.fonnte.token' => 'test-fonnte-token',
        'services.fonnte.url' => 'https://api.fonnte.com/send',
    ]);

    $admin = tankInspectionTestUser('Admin');
    $guard = tankInspectionTestUser('Security Guard');
    $inspection = tankInspectionTestRecord($guard);

    TankInspectionSetting::current()->update([
        'email_enabled' => false,
        'wa_enabled' => false,
    ]);

    $this->actingAs($admin)
        ->post(route('tank-inspections.resend-approval', $inspection))
        ->assertRedirect(route('tank-inspections.index'))
        ->assertSessionHas('error');

    Mail::assertNothingQueued();
    Http::assertNothingSent();

    TankInspectionSetting::current()->update([
        'email_enabled' => false,
        'wa_enabled' => true,
    ]);

    $this->actingAs($admin)
        ->post(route('tank-inspections.resend-approval', $inspection))
        ->assertRedirect(route('tank-inspections.index'))
        ->assertSessionHas('success');

    Mail::assertNothingQueued();
    Http::assertSentCount(1);

    TankInspectionSetting::current()->update([
        'email_enabled' => true,
        'wa_enabled' => false,
    ]);

    $this->actingAs($admin)
        ->post(route('tank-inspections.resend-approval', $inspection))
        ->assertRedirect(route('tank-inspections.index'))
        ->assertSessionHas('success');

    Mail::assertQueued(TankInspectionApprovalMail::class, 1);
    Http::assertSentCount(1);
});

test('command center can resend approval email for pending inspection only', function () {
    Mail::fake();
    config(['tank_inspection.approval_emails' => ['approver@example.com', 'approver2@example.com']]);

    $admin = tankInspectionTestUser('Admin');
    $guard = tankInspectionTestUser('Security Guard');
    $pending = tankInspectionTestRecord($guard);
    $approved = tankInspectionTestRecord($guard, ['status' => 'approved', 'approved_at' => now()]);

    $this->actingAs($admin)
        ->post(route('tank-inspections.resend-approval', $pending))
        ->assertRedirect(route('tank-inspections.index'));

    Mail::assertQueued(TankInspectionApprovalMail::class, 2);

    Mail::fake();

    $this->actingAs($admin)
        ->post(route('tank-inspections.resend-approval', $approved))
        ->assertRedirect(route('tank-inspections.index'));

    Mail::assertNothingQueued();
});
