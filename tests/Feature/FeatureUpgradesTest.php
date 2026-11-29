<?php

use App\Models\Archive;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\IncomingLetter;
use App\Models\Lecturer;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\User;
use Database\Seeders\LetterTypeSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(LetterTypeSeeder::class);
    Storage::fake('local');
});

function createCompletedMahasiswa(array $overrides = []): User
{
    return User::factory()->mahasiswa()->create(array_merge([
        'phone' => '081234567890',
        'birth_place' => 'Subang',
        'birth_date' => '2003-05-10',
        'address' => 'Jl. Kartini No. 2 Subang',
    ], $overrides));
}

// ==========================================
// 1. USER MANAGEMENT (CRUD, ROLE, RESET PWD)
// ==========================================

test('guest or mahasiswa cannot access user management endpoints', function () {
    $this->get(route('settings.users.index'))->assertRedirect(route('login'));

    $mahasiswa = createCompletedMahasiswa();
    $target = User::factory()->create();

    $this->actingAs($mahasiswa)->get(route('settings.users.index'))->assertForbidden();
    $this->actingAs($mahasiswa)->post(route('settings.users.store'), ['name' => 'Hack'])->assertForbidden();
    $this->actingAs($mahasiswa)->put(route('settings.users.update', $target), ['name' => 'Hack'])->assertForbidden();
    $this->actingAs($mahasiswa)->patch(route('settings.users.reset-password', $target), ['password' => '12345678', 'password_confirmation' => '12345678'])->assertForbidden();
    $this->actingAs($mahasiswa)->delete(route('settings.users.destroy', $target))->assertForbidden();
});

test('admin can manage users, reset password, and cannot delete or demote self', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    // 1. Store user
    $this->actingAs($admin)->post(route('settings.users.store'), [
        'name' => 'Dosen Pejabat Baru',
        'username' => 'pejabat_baru',
        'email' => 'pejabat.baru@unsub.ac.id',
        'role' => 'pejabat',
        'npm' => '0410019299',
        'study_program' => 'Sistem Informasi',
        'phone' => '081234567890',
        'password' => 'SecretPass123!',
    ])->assertSessionHas('success');

    $created = User::where('email', 'pejabat.baru@unsub.ac.id')->first();
    expect($created)->not->toBeNull()
        ->and($created->role)->toBe('pejabat');

    // 2. Update user
    $this->actingAs($admin)->put(route('settings.users.update', $created), [
        'name' => 'Dosen Pejabat Updated',
        'username' => 'pejabat_baru',
        'email' => 'pejabat.baru@unsub.ac.id',
        'role' => 'admin',
        'study_program' => 'Teknik Informatika',
    ])->assertSessionHas('success');

    expect($created->fresh()->role)->toBe('admin');

    // 3. Reset password
    $this->actingAs($admin)->patch(route('settings.users.reset-password', $created), [
        'password' => 'NewPassword2026!',
        'password_confirmation' => 'NewPassword2026!',
    ])->assertSessionHas('success');

    expect(Hash::check('NewPassword2026!', $created->fresh()->password))->toBeTrue();

    // 4. Cannot demote or delete self
    $this->actingAs($admin)->put(route('settings.users.update', $admin), [
        'name' => $admin->name,
        'email' => $admin->email,
        'role' => 'mahasiswa',
    ])->assertSessionHas('error');
    expect($admin->fresh()->role)->toBe('admin');

    $this->actingAs($admin)->delete(route('settings.users.destroy', $admin))
        ->assertSessionHas('error');
    expect(User::find($admin->id))->not->toBeNull();

    // 5. Can delete another user
    $this->actingAs($admin)->delete(route('settings.users.destroy', $created))
        ->assertSessionHas('success');
    expect(User::find($created->id))->toBeNull();
});

// ==========================================
// 2. AUDIT LOG EXPLORER
// ==========================================

test('only admin or pejabat can view security audit logs', function () {
    $mahasiswa = createCompletedMahasiswa();
    $admin = User::factory()->create(['role' => 'admin']);

    $doc = Document::factory()->create(['user_id' => $admin->id]);
    AuditLog::record($doc, 'signed', 'Dokumen ditandatangani oleh pejabat', ['driver' => 'local'], $admin);

    $this->actingAs($mahasiswa)->get(route('settings.audit-logs.index'))->assertForbidden();

    $this->actingAs($admin)
        ->get(route('settings.audit-logs.index', ['action' => 'signed']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Settings/AuditLogs/Index')
            ->has('logs.data', 1)
            ->where('stats.total', 1)
        );
});

// ==========================================
// 3. RBAC FIX, ADVANCED FILTERS & BULK TTE
// ==========================================

test('pejabat with personal email sees all student letters and can filter by letter type and prodi', function () {
    $pejabat = User::factory()->create([
        'role' => 'pejabat',
        'email' => 'pejabat.personal@unsub.ac.id',
    ]);
    $student = createCompletedMahasiswa();
    $types = LetterType::take(2)->get();
    $initialTotal = LetterRequest::count();

    LetterRequest::create([
        'user_id' => $student->id,
        'letter_type_id' => $types[0]->id,
        'student_name' => 'Mahasiswa Filter SI Unik',
        'npm' => 'D1A260001',
        'study_program' => 'Sistem Informasi',
        'semester' => 4,
        'academic_year' => '2026/2027',
        'status' => 'submitted',
    ]);

    LetterRequest::create([
        'user_id' => $student->id,
        'letter_type_id' => $types[1]->id,
        'student_name' => 'Mahasiswa Filter TI Unik',
        'npm' => 'D1A260002',
        'study_program' => 'Teknik Informatika',
        'semester' => 6,
        'academic_year' => '2026/2027',
        'status' => 'submitted',
    ]);

    // Sees all letters despite personal email
    $this->actingAs($pejabat)->get(route('letters.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('letters.total', $initialTotal + 2));

    // Filter by study_program + search
    $this->actingAs($pejabat)->get(route('letters.index', ['search' => 'Mahasiswa Filter', 'study_program' => 'Teknik Informatika']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('letters.data', 1));

    // Filter by letter_type_id + search
    $this->actingAs($pejabat)->get(route('letters.index', ['search' => 'Mahasiswa Filter', 'letter_type_id' => $types[0]->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('letters.data', 1));
});

test('admin can bulk sign and bulk toggle download while mahasiswa is forbidden', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $student = createCompletedMahasiswa();
    $type = LetterType::where('code', 'keterangan_kuliah_non_pns')->first() ?? LetterType::first();

    $letter1 = LetterRequest::create([
        'user_id' => $student->id,
        'letter_type_id' => $type->id,
        'student_name' => 'Mahasiswa Satu',
        'npm' => 'D1A260101',
        'study_program' => 'Sistem Informasi',
        'semester' => 3,
        'academic_year' => '2026/2027',
        'status' => 'submitted',
        'signer_name' => 'BAGUS ALI AKBAR, S.Si., M.Kom',
        'signer_title' => 'Ka. Program Studi',
    ]);

    $letter2 = LetterRequest::create([
        'user_id' => $student->id,
        'letter_type_id' => $type->id,
        'student_name' => 'Mahasiswa Dua',
        'npm' => 'D1A260102',
        'study_program' => 'Sistem Informasi',
        'semester' => 5,
        'academic_year' => '2026/2027',
        'status' => 'submitted',
        'signer_name' => 'BAGUS ALI AKBAR, S.Si., M.Kom',
        'signer_title' => 'Ka. Program Studi',
    ]);

    // Mahasiswa forbidden
    $this->actingAs($student)->post(route('letters.bulk-sign'), ['uuids' => [$letter1->uuid]])->assertForbidden();
    $this->actingAs($student)->patch(route('letters.bulk-toggle-download'), ['uuids' => [$letter1->uuid], 'can_download_pdf' => true])->assertForbidden();

    // Admin bulk signs both
    $this->actingAs($admin)->post(route('letters.bulk-sign'), [
        'uuids' => [$letter1->uuid, $letter2->uuid],
    ])->assertSessionHas('success');

    expect($letter1->fresh()->status)->toBe('signed')
        ->and($letter2->fresh()->status)->toBe('signed');

    // Admin bulk enables download
    $this->actingAs($admin)->patch(route('letters.bulk-toggle-download'), [
        'uuids' => [$letter1->uuid, $letter2->uuid],
        'can_download_pdf' => true,
    ])->assertSessionHas('success');

    expect($letter1->fresh()->can_download_pdf)->toBeTrue()
        ->and($letter2->fresh()->can_download_pdf)->toBeTrue();
});

// ==========================================
// 4. EXCEL BUKU AGENDA EXPORTS
// ==========================================

test('admin can export letters, incoming letters, and archives to excel while mahasiswa is forbidden', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $mahasiswa = createCompletedMahasiswa();

    $this->actingAs($mahasiswa)->get(route('letters.export'))->assertForbidden();
    $this->actingAs($mahasiswa)->get(route('incoming-letters.export'))->assertForbidden();
    $this->actingAs($mahasiswa)->get(route('archives.export'))->assertForbidden();

    $excelMime = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    $this->actingAs($admin)->get(route('letters.export'))
        ->assertOk()
        ->assertHeader('content-type', $excelMime);

    $this->actingAs($admin)->get(route('incoming-letters.export'))
        ->assertOk()
        ->assertHeader('content-type', $excelMime);

    $this->actingAs($admin)->get(route('archives.export'))
        ->assertOk()
        ->assertHeader('content-type', $excelMime);
});

// ==========================================
// 5. GLOBAL SEARCH (CTRL + K) & DASHBOARD ANALYTICS
// ==========================================

test('global search isolates mahasiswa results and returns cross-module matches for admin', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $studentA = createCompletedMahasiswa(['name' => 'Rina Kartika']);
    $studentB = createCompletedMahasiswa(['name' => 'Doni Rahasia']);
    $type = LetterType::first();

    LetterRequest::create([
        'user_id' => $studentA->id,
        'letter_type_id' => $type->id,
        'student_name' => 'Rina Kartika',
        'npm' => 'D1A260777',
        'study_program' => 'Sistem Informasi',
        'semester' => 3,
        'academic_year' => '2026/2027',
        'purpose' => 'Beasiswa Unsub Spesial',
        'status' => 'submitted',
    ]);

    LetterRequest::create([
        'user_id' => $studentB->id,
        'letter_type_id' => $type->id,
        'student_name' => 'Doni Rahasia',
        'npm' => 'D1A260888',
        'study_program' => 'Sistem Informasi',
        'semester' => 5,
        'academic_year' => '2026/2027',
        'purpose' => 'Magang Rahasia',
        'status' => 'submitted',
    ]);

    IncomingLetter::create([
        'reference_number' => '421/UNSUB/2026',
        'sender' => 'Rektorat Unsub',
        'subject' => 'Undangan Beasiswa Unsub Spesial',
        'letter_date' => '2026-11-10',
        'received_date' => '2026-11-11',
        'category' => 'Undangan',
        'status' => 'received',
    ]);

    Lecturer::create([
        'name' => 'Dr. Unsub Pengajar',
        'nidn' => '0410101010',
        'is_active' => true,
    ]);

    Archive::create([
        'title' => 'Arsip Beasiswa Unsub Spesial',
        'letter_date' => '2026-11-10',
        'letter_type' => 'keluar',
        'created_by' => $admin->id,
    ]);

    // Mahasiswa A must NOT see Student B's letter
    $this->actingAs($studentA)->getJson(route('global-search', ['q' => 'Magang Rahasia']))
        ->assertOk()
        ->assertJsonCount(0, 'results');

    // Admin sees cross-module results
    $adminRes = $this->actingAs($admin)->getJson(route('global-search', ['q' => 'Unsub']));
    $adminRes->assertOk();
    expect(count($adminRes->json('results')))->toBeGreaterThanOrEqual(3);
});

test('admin dashboard includes 6-month trend, top letter types, and SLA analytics', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->has('analytics.monthlyTrend', 6)
            ->has('analytics.topLetterTypes')
            ->has('analytics.sla')
        );
});
