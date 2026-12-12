<?php

use App\Enums\NewsStatus;
use App\Models\NewsArticle;
use App\Models\User;
use App\Notifications\NewsTakenDown;
use App\Support\NewsRotation;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ViewErrorBag;

test('saving news requires a cover and stores a private draft regardless of supplied moderation fields', function () {
    $this->freezeTime();
    Storage::fake('public');
    $eo = User::factory()->eo()->create();
    $payload = [
        'title' => 'Festival Draft', 'summary' => 'Persiapan festival.', 'body' => 'Informasi lengkap festival.',
        'activity_date' => today()->addDays(20)->toDateString(), 'open_volunteer_date' => today()->addDays(10)->toDateString(),
        'status' => 'approved', 'published_at' => now()->toDateTimeString(), 'reviewed_by' => $eo->id,
    ];

    $this->actingAs($eo, 'eo')->get(route('eo.news.create'))->assertOk()->assertSee('Simpan Draft')->assertDontSee('Terbitkan Berita');
    $this->post(route('eo.news.store'), $payload)->assertSessionHasErrors(['cover_image' => 'Gambar sampul wajib diunggah.']);
    $this->assertDatabaseCount('news_articles', 0);

    $this->post(route('eo.news.store'), $payload + ['cover_image' => UploadedFile::fake()->image('sampul.jpg')])
        ->assertSessionHasNoErrors()->assertRedirect(route('eo.news.index'));
    $article = NewsArticle::sole();
    expect($article->status)->toBe(NewsStatus::Draft);
    expect($article->published_at)->toBeNull();
    expect($article->reviewed_by)->toBeNull();
    Storage::disk('public')->assertExists($article->cover_path);
    $this->get(route('eo.news.index'))->assertOk()->assertSee('Ajukan')->assertSee('Edit')->assertSee('Hapus')->assertDontSee('Menunggu Tinjauan');
    $this->get(route('home', ['berita' => $article->id]))->assertOk()->assertDontSee($article->title);
});

test('a submitted draft is locked for its EO and enters the admin review queue before publication', function () {
    $this->freezeTime();
    $eo = User::factory()->eo()->create();
    $article = NewsArticle::factory()->draft()->for($eo, 'author')->create();

    $this->actingAs($eo, 'eo')->post(route('eo.news.submit', $article))->assertRedirect(route('eo.news.index'));
    expect($article->fresh()->status)->toBe(NewsStatus::PendingReview);
    expect($article->fresh()->submitted_at)->not->toBeNull();
    $this->get(route('eo.news.index'))->assertOk()->assertSee('Menunggu Tinjauan')->assertDontSee('>Ajukan<', false)
        ->assertDontSee(route('eo.news.edit', $article), false)->assertDontSee(route('eo.news.destroy', $article), false);
    $this->get(route('eo.news.edit', $article))->assertForbidden();
    $this->put(route('eo.news.update', $article), ['title' => 'Unauthorized revision'])->assertForbidden();
    $this->delete(route('eo.news.destroy', $article))->assertForbidden();
    $this->post(route('eo.news.submit', $article))->assertConflict();
    $this->get(route('home', ['berita' => $article->id]))->assertOk()->assertDontSee($article->title);

    $this->actingAs(User::factory()->admin()->create(), 'admin')->get(route('admin.news.index'))
        ->assertOk()->assertSee('Antrean Tinjauan')->assertSee($article->title)->assertSee($eo->email)->assertSee($article->body)
        ->assertSee(route('admin.news.approve', $article), false)->assertSee(route('admin.news.reject', $article), false);
});

test('submission rejects another EOs draft and a draft without a cover', function () {
    $other = User::factory()->eo()->create();
    $article = NewsArticle::factory()->draft()->create(['cover_path' => null, 'cover_url' => null]);

    $this->actingAs($other, 'eo')->post(route('eo.news.submit', $article))->assertForbidden();
    $this->actingAs($article->author, 'eo')->post(route('eo.news.submit', $article))
        ->assertSessionHasErrors(['cover_image' => 'Gambar sampul wajib diunggah sebelum berita diajukan.']);
    expect($article->fresh()->status)->toBe(NewsStatus::Draft);
});

test('admin approval publishes the article and prevents further editing or decisions', function () {
    $this->freezeTime();
    $admin = User::factory()->admin()->create();
    $article = NewsArticle::factory()->pendingReview()->create();

    $this->actingAs($admin, 'admin')->post(route('admin.news.approve', $article))->assertRedirect(route('admin.news.index'));
    $article->refresh();
    expect($article->status)->toBe(NewsStatus::Approved);
    expect($article->reviewed_by)->toBe($admin->id);
    expect($article->published_at)->not->toBeNull();
    expect($article->reviewed_at)->not->toBeNull();
    $this->get(route('admin.news.index'))->assertOk()->assertSee('Daftar Berita')->assertSee('Tayang')->assertDontSee(route('admin.news.approve', $article), false);
    $this->post(route('admin.news.approve', $article))->assertConflict();
    $this->post(route('admin.news.reject', $article), ['rejection_reason' => 'Too late'])->assertConflict();
    $this->get(route('home', ['berita' => $article->id]))->assertOk()->assertSee($article->title);
    $this->actingAs($article->author, 'eo')->get(route('eo.news.index'))->assertOk()->assertSee('Disetujui')->assertDontSee(route('eo.news.edit', $article), false);
    $this->put(route('eo.news.update', $article), [])->assertForbidden();
    $this->delete(route('eo.news.destroy', $article))->assertForbidden();
});

test('admin rejection needs a reason and the EO can revise and resubmit the same article', function () {
    $this->freezeTime();
    $admin = User::factory()->admin()->create();
    $article = NewsArticle::factory()->pendingReview()->create();
    $reason = 'Lengkapi persyaratan volunteer. <script>alert(1)</script>';

    $this->actingAs($admin, 'admin')->from(route('admin.news.index'))
        ->post(route('admin.news.reject', $article), ['news_id' => $article->id, 'rejection_reason' => ' '])
        ->assertRedirect(route('admin.news.index'))->assertSessionHasErrors(['rejection_reason' => 'Alasan penolakan wajib diisi.']);
    expect($article->fresh()->status)->toBe(NewsStatus::PendingReview);
    $this->withCookie(config('session.cookie'), session()->getId())->get(route('admin.news.index'))->assertOk()
        ->assertViewHas('errors', fn (ViewErrorBag $errors): bool => $errors->has('rejection_reason'))
        ->assertSee('Alasan penolakan wajib diisi.');

    $this->post(route('admin.news.reject', $article), ['rejection_reason' => $reason])->assertRedirect(route('admin.news.index'));
    expect($article->fresh()->status)->toBe(NewsStatus::Rejected);
    expect($article->fresh()->rejection_reason)->toBe($reason);
    expect($article->fresh()->reviewed_by)->toBe($admin->id);
    $this->actingAs($article->author, 'eo')->get(route('eo.news.index'))
        ->assertOk()->assertSee('Ditolak')->assertSee('Lihat detail')->assertSee($reason)->assertDontSee('<script>alert(1)</script>', false);
    $this->get(route('eo.news.edit', $article))->assertOk()->assertSee($article->title);
    $this->put(route('eo.news.update', $article), [
        'title' => 'Festival Direvisi', 'summary' => $article->summary, 'body' => 'Syarat volunteer lengkap.',
        'activity_date' => $article->activity_date->toDateString(), 'open_volunteer_date' => $article->open_volunteer_date->toDateString(),
        'status' => 'approved',
    ])->assertSessionHasNoErrors()->assertRedirect(route('eo.news.index'));
    expect($article->fresh()->status)->toBe(NewsStatus::Draft);
    expect($article->fresh()->rejection_reason)->toBeNull();
    expect($article->fresh()->reviewed_by)->toBeNull();
    $this->post(route('eo.news.submit', $article))->assertRedirect(route('eo.news.index'));
    expect($article->fresh()->status)->toBe(NewsStatus::PendingReview);
    $this->assertDatabaseCount('news_articles', 1);
});

test('draft and rejected news can be deleted after confirmation', function (string $state) {
    $article = NewsArticle::factory()->{$state}()->create();
    $this->actingAs($article->author, 'eo')->get(route('eo.news.index'))
        ->assertOk()->assertSee('Apakah Anda benar-benar ingin menghapus')->assertSee('Ya, Hapus')->assertSee('Tidak');
    $this->delete(route('eo.news.destroy', $article))->assertRedirect(route('eo.news.index'));
    $this->assertSoftDeleted('news_articles', ['id' => $article->id]);
})->with(['draft', 'rejected']);

test('moderation endpoints require an authenticated admin', function (?string $role) {
    $article = NewsArticle::factory()->pendingReview()->create();
    if ($role !== null) {
        $this->actingAs(User::factory()->create(['role' => $role]), $role === 'eo' ? 'eo' : 'crew');
    }
    foreach (['approve', 'reject', 'takedown'] as $action) {
        $response = $this->post(route('admin.news.'.$action, $article), ['rejection_reason' => 'Invalid reviewer']);
        if ($role === null) {
            $response->assertRedirect(route('login'));
        } else {
            $response->assertForbidden();
        }
    }
    expect($article->fresh()->status)->toBe(NewsStatus::PendingReview);
})->with([null, 'eo', 'volunteer']);

test('admin cannot approve a draft or a submission without a cover', function (bool $submitted) {
    $article = NewsArticle::factory()->create([
        'status' => $submitted ? NewsStatus::PendingReview : NewsStatus::Draft,
        'published_at' => null, 'cover_path' => null, 'cover_url' => null,
    ]);
    $this->actingAs(User::factory()->admin()->create(), 'admin')->post(route('admin.news.approve', $article))->assertConflict();
    expect($article->fresh()->published_at)->toBeNull();
})->with([false, true]);

test('only approved news is available through rotation direct popups interest and saved news', function (NewsStatus $status) {
    $this->freezeTime();
    $article = NewsArticle::factory()->create(['status' => $status]);
    $crew = User::factory()->create();
    $article->interestedUsers()->attach($crew, ['created_at' => now()]);

    $this->get(route('home', ['berita' => $article->id]))->assertOk()->assertDontSee($article->title);
    $this->actingAs($crew, 'crew')->post(route('news.interest', $article))->assertNotFound();
    $this->get(route('crew.news.interested'))->assertOk()->assertDontSee($article->title);
})->with([NewsStatus::Draft, NewsStatus::PendingReview, NewsStatus::Rejected, NewsStatus::TakenDown]);

test('approved news remains live on open volunteer day and is marked completed the following day', function () {
    $this->freezeTime();
    $article = NewsArticle::factory()->create(['open_volunteer_date' => today()]);
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin, 'admin')->get(route('admin.news.index'))->assertOk()->assertSee('Tayang');
    $this->get(route('home', ['berita' => $article->id]))->assertOk()->assertSee($article->title);
    $this->travel(1)->days();
    $this->get(route('admin.news.index'))->assertOk()->assertSee($article->title)->assertSee('Selesai')->assertDontSee('>Tayang<', false);
    $this->get(route('home', ['berita' => $article->id]))->assertOk()->assertDontSee($article->title);
});

test('takedown immediately hides selected news keeps its history and emails its EO once', function () {
    $this->freezeTime();
    Notification::fake();
    $article = NewsArticle::factory()->create();
    $admin = User::factory()->admin()->create();
    expect(app(NewsRotation::class)->daily()->modelKeys())->toContain($article->id);

    $this->actingAs($admin, 'admin')->post(route('admin.news.takedown', $article))->assertRedirect(route('admin.news.index'));
    expect($article->fresh()->status)->toBe(NewsStatus::TakenDown);
    expect($article->fresh()->taken_down_by)->toBe($admin->id);
    expect($article->fresh()->taken_down_at)->not->toBeNull();
    expect($article->fresh()->deleted_at)->toBeNull();
    $this->get(route('home', ['berita' => $article->id]))->assertOk()->assertDontSee($article->title);
    $this->get(route('admin.news.index'))->assertOk()->assertSee($article->title)->assertSee('Ditakedown');
    $this->post(route('admin.news.takedown', $article))->assertConflict();
    Notification::assertSentToTimes($article->author, NewsTakenDown::class, 1);
    Notification::assertSentTo($article->author, NewsTakenDown::class, function (NewsTakenDown $notification, array $channels) use ($article): bool {
        return $notification->article->is($article) && $channels === ['mail'];
    });
    $this->actingAs($article->author, 'eo')->get(route('eo.news.index'))->assertOk()->assertSee('Ditakedown admin');
    $this->get(route('eo.news.edit', $article))->assertForbidden();
    $this->delete(route('eo.news.destroy', $article))->assertForbidden();
});

test('takedown cannot remove a draft before an admin approves it', function () {
    Notification::fake();
    $article = NewsArticle::factory()->draft()->create();
    $this->actingAs(User::factory()->admin()->create(), 'admin')->post(route('admin.news.takedown', $article))->assertConflict();
    expect($article->fresh()->status)->toBe(NewsStatus::Draft);
    Notification::assertNothingSent();
});

test('takedown mail follows the configured queue connection including synchronous delivery', function (string $configuredConnection) {
    $this->freezeTime();
    config(['queue.default' => $configuredConnection]);
    Queue::fake([SendQueuedNotifications::class]);
    $article = NewsArticle::factory()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin, 'admin')->post(route('admin.news.takedown', $article))->assertRedirect(route('admin.news.index'));

    expect($article->fresh()->status)->toBe(NewsStatus::TakenDown);
    Queue::assertPushed(SendQueuedNotifications::class, function (SendQueuedNotifications $job) use ($article, $configuredConnection): bool {
        return $job->connection === $configuredConnection
            && $job->afterCommit === true
            && $job->channels === ['mail']
            && $job->notifiables->modelKeys() === [$article->user_id]
            && $job->notification instanceof NewsTakenDown
            && $job->notification->article->is($article);
    });
})->with(['sync', 'database', 'redis']);

test('takedown email explains the removal and links back to the EO news list', function () {
    $article = NewsArticle::factory()->make(['title' => 'Festival Kota']);
    $author = User::factory()->eo()->make(['name' => 'EO Kota']);
    $email = (new NewsTakenDown($article))->toMail($author);

    expect($email->subject)->toBe('Berita Anda ditakedown oleh admin: Festival Kota');
    expect(implode(' ', $email->introLines))->toContain('tidak lagi masuk rotasi berita');
    expect($email->actionUrl)->toBe(route('eo.news.index'));
});

test('takedown email escapes the EO name and news title', function () {
    $article = NewsArticle::factory()->make(['title' => '<script>alert(1)</script>']);
    $author = User::factory()->eo()->make(['name' => '<script>alert(2)</script>']);

    $html = (string) (new NewsTakenDown($article))->toMail($author)->render();

    expect($html)->toContain('&lt;script&gt;')->not->toContain('<script>alert(1)</script>', '<script>alert(2)</script>');
});
