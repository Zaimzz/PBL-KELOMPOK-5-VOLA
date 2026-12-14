<?php

use App\Enums\NewsStatus;
use App\Models\NewsArticle;
use App\Models\OrganizerProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

function createEoForNews(): User
{
    $eo = User::factory()->eo()->create();
    OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);

    return $eo;
}

function validNewsPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Open Volunteer Festival Kota Malang 2027',
        'summary' => 'Pendaftaran volunteer untuk mendukung acara festival kreatif tahunan.',
        'body' => 'Kami membuka kesempatan bagi mahasiswa dan masyarakat umum untuk bergabung sebagai crew acara.',
        'activity_date' => today()->addDays(20)->format('Y-m-d'),
        'open_volunteer_date' => today()->addDays(10)->format('Y-m-d'),
        'cover_image' => UploadedFile::fake()->image('cover.png', 1200, 630),
    ], $overrides);
}

// ============================================================
// Akses & Daftar Berita (index)
// ============================================================

test('guest tidak bisa mengakses halaman berita EO', function () {
    $this->get(route('eo.news.index'))
        ->assertRedirect(route('login'));
});

test('volunteer dan admin tidak bisa mengakses halaman berita EO', function () {
    $volunteer = User::factory()->volunteer()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($volunteer)
        ->get(route('eo.news.index'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('eo.news.index'))
        ->assertForbidden();
});

test('eo hanya melihat daftar berita miliknya sendiri beserta jumlah peminat', function () {
    $eo = createEoForNews();
    $otherEo = createEoForNews();
    $volunteer = User::factory()->volunteer()->create();

    $ownNews = NewsArticle::factory()->for($eo, 'author')->create([
        'title' => 'Berita Milik EO Sendiri',
    ]);
    DB::table('news_interests')->insert([
        'news_article_id' => $ownNews->id,
        'user_id' => $volunteer->id,
        'created_at' => now(),
    ]);

    NewsArticle::factory()->for($otherEo, 'author')->create([
        'title' => 'Berita Rahasia EO Lain',
    ]);

    $response = $this->actingAs($eo)
        ->get(route('eo.news.index'))
        ->assertOk()
        ->assertViewIs('eo.news.index')
        ->assertSee('Berita Milik EO Sendiri')
        ->assertDontSee('Berita Rahasia EO Lain');

    $articles = $response->viewData('articles');
    expect($articles->total())->toBe(1);
    expect($articles->first()->interested_users_count)->toBe(1);
});

// ============================================================
// Pembuatan Draft Berita (create & store)
// ============================================================

test('eo bisa membuka form tambah berita', function () {
    $eo = createEoForNews();

    $this->actingAs($eo)
        ->get(route('eo.news.create'))
        ->assertOk()
        ->assertViewIs('eo.news.form');
});

test('eo bisa membuat draft berita baru dengan sampul terkonversi webp', function () {
    Storage::fake('public');
    $eo = createEoForNews();

    $this->actingAs($eo)
        ->post(route('eo.news.store'), validNewsPayload())
        ->assertRedirect(route('eo.news.index'))
        ->assertSessionHas('success');

    $article = NewsArticle::query()->where('user_id', $eo->id)->firstOrFail();

    expect($article->title)->toBe('Open Volunteer Festival Kota Malang 2027')
        ->and($article->status)->toBe(NewsStatus::Draft)
        ->and($article->published_at)->toBeNull()
        ->and($article->cover_path)->toEndWith('.webp');

    Storage::disk('public')->assertExists($article->cover_path);
});

test('pembuatan berita menolak field wajib kosong, batas karakter, dan injeksi cover_url', function () {
    $eo = createEoForNews();

    $this->actingAs($eo)
        ->post(route('eo.news.store'), [
            'title' => '',
            'summary' => '',
            'body' => '',
            'activity_date' => '',
            'open_volunteer_date' => '',
            'cover_url' => 'https://evil.example.com/cover.jpg',
        ])
        ->assertSessionHasErrors([
            'title',
            'summary',
            'body',
            'activity_date',
            'open_volunteer_date',
            'cover_image',
            'cover_url',
        ]);
});

test('pembuatan berita menolak open_volunteer_date setelah activity_date', function () {
    Storage::fake('public');
    $eo = createEoForNews();

    $this->actingAs($eo)
        ->post(route('eo.news.store'), validNewsPayload([
            'activity_date' => today()->addDays(10)->format('Y-m-d'),
            'open_volunteer_date' => today()->addDays(15)->format('Y-m-d'),
        ]))
        ->assertSessionHasErrors('open_volunteer_date');
});

test('pembuatan berita menolak file sampul bukan gambar atau melebihi 2MB', function () {
    Storage::fake('public');
    $eo = createEoForNews();

    $this->actingAs($eo)
        ->post(route('eo.news.store'), validNewsPayload([
            'cover_image' => UploadedFile::fake()->create('dokumen.pdf', 150, 'application/pdf'),
        ]))
        ->assertSessionHasErrors('cover_image');

    $this->actingAs($eo)
        ->post(route('eo.news.store'), validNewsPayload([
            'cover_image' => UploadedFile::fake()->image('terlalu-besar.jpg')->size(2049),
        ]))
        ->assertSessionHasErrors('cover_image');
});

// ============================================================
// Edit, Update & Revisi Berita (edit & update)
// ============================================================

test('eo bisa mengedit dan memperbarui berita draft tanpa wajib mengganti sampul', function () {
    $eo = createEoForNews();
    $article = NewsArticle::factory()->draft()->for($eo, 'author')->create([
        'title' => 'Judul Awal Draft',
    ]);

    $this->actingAs($eo)
        ->get(route('eo.news.edit', $article))
        ->assertOk()
        ->assertViewIs('eo.news.form');

    $this->actingAs($eo)
        ->put(route('eo.news.update', $article), [
            'title' => 'Judul Draft Diperbarui',
            'summary' => 'Ringkasan baru yang diperbarui.',
            'body' => 'Isi berita lengkap setelah diperbarui oleh EO.',
            'activity_date' => today()->addDays(25)->format('Y-m-d'),
            'open_volunteer_date' => today()->addDays(12)->format('Y-m-d'),
        ])
        ->assertRedirect(route('eo.news.index'))
        ->assertSessionHas('success');

    $article->refresh();
    expect($article->title)->toBe('Judul Draft Diperbarui')
        ->and($article->status)->toBe(NewsStatus::Draft)
        ->and($article->hasCover())->toBeTrue();
});

test('eo mengganti sampul saat update akan menghapus file sampul lama', function () {
    Storage::fake('public');
    $eo = createEoForNews();

    $this->actingAs($eo)
        ->post(route('eo.news.store'), validNewsPayload())
        ->assertRedirect(route('eo.news.index'));

    $article = NewsArticle::query()->where('user_id', $eo->id)->firstOrFail();
    $oldCoverPath = $article->cover_path;
    Storage::disk('public')->assertExists($oldCoverPath);

    $this->actingAs($eo)
        ->put(route('eo.news.update', $article), validNewsPayload([
            'title' => 'Berita Dengan Sampul Baru',
            'cover_image' => UploadedFile::fake()->image('sampul-baru.jpg', 1000, 600),
        ]))
        ->assertRedirect(route('eo.news.index'));

    $article->refresh();
    expect($article->cover_path)->not->toBe($oldCoverPath)
        ->and($article->cover_path)->toEndWith('.webp')
        ->and($article->cover_url)->toBeNull();

    Storage::disk('public')->assertExists($article->cover_path);
    Storage::disk('public')->assertMissing($oldCoverPath);
});

test('eo dapat merevisi berita ditolak dan status kembali ke draft tanpa sisa catatan review', function () {
    $eo = createEoForNews();
    $admin = User::factory()->admin()->create();

    $article = NewsArticle::factory()->rejected()->for($eo, 'author')->create([
        'submitted_at' => now()->subDay(),
        'reviewed_at' => now()->subHours(2),
        'reviewed_by' => $admin->id,
        'rejection_reason' => 'Tanggal open volunteer perlu diperjelas.',
    ]);

    $this->actingAs($eo)
        ->get(route('eo.news.edit', $article))
        ->assertOk()
        ->assertSee('Tanggal open volunteer perlu diperjelas.');

    $this->actingAs($eo)
        ->put(route('eo.news.update', $article), [
            'title' => 'Berita Setelah Revisi Admin',
            'summary' => 'Ringkasan yang sudah direvisi sesuai catatan admin.',
            'body' => 'Detail kegiatan dan syarat volunteer yang sudah dilengkapi.',
            'activity_date' => today()->addDays(30)->format('Y-m-d'),
            'open_volunteer_date' => today()->addDays(15)->format('Y-m-d'),
        ])
        ->assertRedirect(route('eo.news.index'));

    $article->refresh();
    expect($article->status)->toBe(NewsStatus::Draft)
        ->and($article->rejection_reason)->toBeNull()
        ->and($article->submitted_at)->toBeNull()
        ->and($article->reviewed_at)->toBeNull()
        ->and($article->reviewed_by)->toBeNull();
});

test('eo tidak bisa membuka form edit atau mengubah berita milik EO lain', function () {
    $eo = createEoForNews();
    $otherEo = createEoForNews();
    $otherArticle = NewsArticle::factory()->draft()->for($otherEo, 'author')->create();

    $this->actingAs($eo)
        ->get(route('eo.news.edit', $otherArticle))
        ->assertForbidden();

    $this->actingAs($eo)
        ->put(route('eo.news.update', $otherArticle), [
            'title' => 'Upaya Ubah Berita EO Lain',
            'summary' => 'Ringkasan ilegal.',
            'body' => 'Isi ilegal.',
            'activity_date' => today()->addDays(20)->format('Y-m-d'),
            'open_volunteer_date' => today()->addDays(10)->format('Y-m-d'),
        ])
        ->assertForbidden();
});

test('eo tidak bisa mengedit atau mengubah berita yang berstatus terkunci', function (NewsStatus $lockedStatus) {
    $eo = createEoForNews();
    $article = NewsArticle::factory()->draft()->for($eo, 'author')->create([
        'status' => $lockedStatus,
    ]);

    $this->actingAs($eo)
        ->get(route('eo.news.edit', $article))
        ->assertForbidden();

    $this->actingAs($eo)
        ->put(route('eo.news.update', $article), [
            'title' => 'Ubah Berita Terkunci',
            'summary' => 'Ringkasan baru.',
            'body' => 'Isi baru.',
            'activity_date' => today()->addDays(20)->format('Y-m-d'),
            'open_volunteer_date' => today()->addDays(10)->format('Y-m-d'),
        ])
        ->assertForbidden();
})->with([
    'pending_review' => [NewsStatus::PendingReview],
    'approved' => [NewsStatus::Approved],
    'taken_down' => [NewsStatus::TakenDown],
]);

// ============================================================
// Pengajuan Review Berita (submit)
// ============================================================

test('eo bisa mengajukan berita draft lengkap untuk review admin', function () {
    $eo = createEoForNews();
    $article = NewsArticle::factory()->draft()->for($eo, 'author')->create();

    $this->actingAs($eo)
        ->post(route('eo.news.submit', $article))
        ->assertRedirect(route('eo.news.index'))
        ->assertSessionHas('success');

    $article->refresh();
    expect($article->status)->toBe(NewsStatus::PendingReview)
        ->and($article->submitted_at)->not->toBeNull();
});

test('pengajuan berita ditolak jika tanpa sampul, bukan draft, atau milik EO lain', function () {
    $eo = createEoForNews();
    $otherEo = createEoForNews();

    // Tanpa sampul -> error validasi cover_image
    $noCoverArticle = NewsArticle::factory()->draft()->for($eo, 'author')->create([
        'cover_path' => null,
        'cover_url' => null,
    ]);
    $this->actingAs($eo)
        ->post(route('eo.news.submit', $noCoverArticle))
        ->assertSessionHasErrors('cover_image');
    expect($noCoverArticle->fresh()->status)->toBe(NewsStatus::Draft);

    // Bukan draft (sudah pending_review) -> 409 Conflict
    $pendingArticle = NewsArticle::factory()->pendingReview()->for($eo, 'author')->create();
    $this->actingAs($eo)
        ->post(route('eo.news.submit', $pendingArticle))
        ->assertStatus(409);

    // Berita milik EO lain -> 403 Forbidden
    $otherArticle = NewsArticle::factory()->draft()->for($otherEo, 'author')->create();
    $this->actingAs($eo)
        ->post(route('eo.news.submit', $otherArticle))
        ->assertForbidden();
});

// ============================================================
// Hapus Berita (destroy)
// ============================================================

test('eo bisa menghapus berita draft atau rejected beserta file sampulnya', function () {
    Storage::fake('public');
    $eo = createEoForNews();

    $this->actingAs($eo)
        ->post(route('eo.news.store'), validNewsPayload())
        ->assertRedirect(route('eo.news.index'));

    $article = NewsArticle::query()->where('user_id', $eo->id)->firstOrFail();
    $coverPath = $article->cover_path;
    Storage::disk('public')->assertExists($coverPath);

    $this->actingAs($eo)
        ->delete(route('eo.news.destroy', $article))
        ->assertRedirect(route('eo.news.index'))
        ->assertSessionHas('success');

    expect(NewsArticle::find($article->id))->toBeNull()
        ->and(NewsArticle::withTrashed()->find($article->id))->not->toBeNull();
    Storage::disk('public')->assertMissing($coverPath);
});

test('eo tidak bisa menghapus berita berstatus terkunci atau milik EO lain', function () {
    $eo = createEoForNews();
    $otherEo = createEoForNews();

    $pendingArticle = NewsArticle::factory()->pendingReview()->for($eo, 'author')->create();
    $approvedArticle = NewsArticle::factory()->for($eo, 'author')->create();
    $otherDraft = NewsArticle::factory()->draft()->for($otherEo, 'author')->create();

    $this->actingAs($eo)
        ->delete(route('eo.news.destroy', $pendingArticle))
        ->assertForbidden();

    $this->actingAs($eo)
        ->delete(route('eo.news.destroy', $approvedArticle))
        ->assertForbidden();

    $this->actingAs($eo)
        ->delete(route('eo.news.destroy', $otherDraft))
        ->assertForbidden();
});
