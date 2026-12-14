<?php

use App\Enums\UserStatus;
use App\Models\NewsArticle;
use App\Models\User;
use App\Notifications\OpenVolunteerReminder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;

test('applying the news date immediately sends due reminders once and resetting restores the real date', function (): void {
    $this->travelTo('2026-12-25 12:00:00');
    Notification::fake();
    $admin = User::factory()->admin()->create();
    $reader = User::factory()->create();
    $articles = NewsArticle::factory()->count(2)->sequence(
        ['open_volunteer_date' => '2026-12-25'],
        ['open_volunteer_date' => '2026-12-26'],
    )->create(['published_at' => '2026-12-20 12:00:00']);
    foreach ($articles as $article) {
        $article->interestedUsers()->attach($reader, ['created_at' => '2026-12-21 09:00:00']);
    }

    $url = route('admin.news-date.update');
    $this->actingAs($admin, 'admin')->put($url, ['simulated_date' => '2026-12-24'])
        ->assertRedirect(route('admin.news.index'))
        ->assertSessionHas('success', 'Tanggal berita diperbarui. 1 email pengingat H-1 terkirim; 0 gagal.');

    Notification::assertSentTo($reader, OpenVolunteerReminder::class, ['article' => $articles->first(), 'testDate' => null]);
    Notification::assertCount(1);
    $this->put($url, ['simulated_date' => '2026-12-24'])
        ->assertSessionHas('success', 'Tanggal berita diperbarui. 0 email pengingat H-1 terkirim; 0 gagal.');
    $this->artisan('news:send-volunteer-reminders')->assertSuccessful();
    Notification::assertCount(1);

    $this->put($url, ['simulated_date' => null])->assertSessionHasNoErrors();
    Notification::assertSentTo($reader, OpenVolunteerReminder::class, ['article' => $articles->last(), 'testDate' => null]);
    Notification::assertCount(2);
});

test('a mail failure keeps the selected date and lets the scheduler retry the reminder', function (): void {
    $this->travelTo('2026-12-13 12:00:00');
    Exceptions::fake();
    $admin = User::factory()->admin()->create();
    $reader = User::factory()->create();
    $article = NewsArticle::factory()->create(['open_volunteer_date' => '2026-12-17']);
    $article->interestedUsers()->attach($reader, ['created_at' => now()]);
    Notification::shouldReceive('send')->once()->andThrow(new RuntimeException('SMTP unavailable'));

    $this->actingAs($admin, 'admin')->put(route('admin.news-date.update'), ['simulated_date' => '2026-12-16'])
        ->assertRedirect(route('admin.news.index'))
        ->assertSessionHasErrors(['reminder' => 'Tanggal berita diperbarui. 0 email pengingat H-1 terkirim; 1 gagal.']);

    $this->assertDatabaseHas('news_rotation_settings', ['id' => 1, 'simulated_date' => '2026-12-16']);
    $this->assertDatabaseHas('news_interests', ['user_id' => $reader->id, 'reminder_sent_at' => null]);
    Notification::fake();
    $this->artisan('news:send-volunteer-reminders')->assertSuccessful();
    Notification::assertSentToTimes($reader, OpenVolunteerReminder::class, 1);
});

test('admin sends a simulated H minus one email only to the chosen interested crew without consuming the real reminder', function (): void {
    $this->travelTo('2026-12-13 12:00:00');
    Notification::fake();
    $admin = User::factory()->admin()->create();
    $reader = User::factory()->create();
    $otherReader = User::factory()->create();
    DB::table('news_rotation_settings')->where('id', 1)->update(['simulated_date' => '2026-12-16']);
    $article = NewsArticle::factory()->create(['open_volunteer_date' => '2026-12-17']);
    $article->interestedUsers()->attach([$reader->id, $otherReader->id], ['created_at' => now()]);
    $otherDate = NewsArticle::factory()->create(['open_volunteer_date' => '2026-12-18']);
    $otherDate->interestedUsers()->attach($reader, ['created_at' => now()]);

    $this->actingAs($admin, 'admin')->post(route('admin.news.reminders.test'), ['email' => $reader->email])
        ->assertRedirect(route('admin.news.index'))->assertSessionHas('success', '1 email uji coba H-1 terkirim; 0 gagal.');

    Notification::assertSentTo($reader, OpenVolunteerReminder::class, function (OpenVolunteerReminder $notification) use ($article): bool {
        return $notification->article->is($article) && $notification->testDate?->toDateString() === '2026-12-16';
    });
    Notification::assertCount(1);
    expect(DB::table('news_interests')->whereNotNull('reminder_sent_at')->count())->toBe(0);

    $this->travelTo('2026-12-16 12:00:00');
    $this->artisan('news:send-volunteer-reminders')->assertSuccessful();

    Notification::assertSentToTimes($reader, OpenVolunteerReminder::class, 2);
    Notification::assertSentToTimes($otherReader, OpenVolunteerReminder::class, 1);
    expect(DB::table('news_interests')->where('news_article_id', $article->id)->whereNotNull('reminder_sent_at')->count())->toBe(2);
});

test('admin can simulate yesterday after a real reminder without changing its delivery time', function (): void {
    $this->travelTo('2026-12-25 12:00:00');
    Notification::fake();
    $admin = User::factory()->admin()->create();
    $reader = User::factory()->create();
    DB::table('news_rotation_settings')->where('id', 1)->update(['simulated_date' => '2026-12-24']);
    $article = NewsArticle::factory()->create([
        'published_at' => '2026-12-20 12:00:00',
        'open_volunteer_date' => '2026-12-25',
    ]);
    $article->interestedUsers()->attach($reader, [
        'created_at' => '2026-12-21 12:00:00',
        'reminder_sent_at' => '2026-12-24 08:00:00',
    ]);

    $this->actingAs($admin, 'admin')->post(route('admin.news.reminders.test'), ['email' => $reader->email])
        ->assertRedirect(route('admin.news.index'))
        ->assertSessionHas('success', '1 email uji coba H-1 terkirim; 0 gagal.');

    Notification::assertSentTo($reader, OpenVolunteerReminder::class, function (OpenVolunteerReminder $notification) use ($article): bool {
        return $notification->article->is($article) && $notification->testDate?->toDateString() === '2026-12-24';
    });
    $this->assertDatabaseHas('news_interests', [
        'news_article_id' => $article->id,
        'user_id' => $reader->id,
        'reminder_sent_at' => '2026-12-24 08:00:00',
    ]);
});

test('test reminder rejects crew who are unverified inactive EO or not interested', function (string $state): void {
    $this->freezeTime();
    Notification::fake();
    $admin = User::factory()->admin()->create();
    $reader = match ($state) {
        'unverified' => User::factory()->unverified()->create(),
        'suspended' => User::factory()->create(['status' => UserStatus::Suspended]),
        'eo' => User::factory()->eo()->create(),
        default => User::factory()->create(),
    };
    $article = NewsArticle::factory()->create(['open_volunteer_date' => today()->addDay()]);

    if ($state !== 'not interested') {
        $article->interestedUsers()->attach($reader, ['created_at' => now()]);
    }

    $this->actingAs($admin, 'admin')->post(route('admin.news.reminders.test'), ['email' => $reader->email])
        ->assertRedirect(route('admin.news.index'))->assertSessionHas('success', '0 email uji coba H-1 terkirim; 0 gagal.');

    Notification::assertNothingSent();
    expect(DB::table('news_interests')->whereNotNull('reminder_sent_at')->count())->toBe(0);
})->with(['unverified', 'suspended', 'eo', 'not interested']);

test('test reminder mail failure is reported to admin without stamping real reminder as sent', function (): void {
    $this->freezeTime();
    Exceptions::fake();
    $admin = User::factory()->admin()->create();
    $reader = User::factory()->create();
    $article = NewsArticle::factory()->create(['open_volunteer_date' => today()->addDay()]);
    $article->interestedUsers()->attach($reader, ['created_at' => now()]);
    Notification::shouldReceive('send')->once()->andThrow(new RuntimeException('SMTP unavailable'));

    $this->actingAs($admin, 'admin')->post(route('admin.news.reminders.test'), ['email' => $reader->email])
        ->assertRedirect(route('admin.news.index'))->assertSessionHasErrors(['reminder' => '0 email uji coba H-1 terkirim; 1 gagal.']);

    Exceptions::assertReported(RuntimeException::class);
    expect(DB::table('news_interests')->value('reminder_sent_at'))->toBeNull();
});

test('admin sees an error without sending mail when the reminder lock cannot be written', function (): void {
    $this->freezeTime();
    Notification::fake();
    Exceptions::fake();
    $admin = User::factory()->admin()->create();
    $reader = User::factory()->create();
    $article = NewsArticle::factory()->create(['open_volunteer_date' => today()->addDay()]);
    $article->interestedUsers()->attach($reader, ['created_at' => now()]);
    config(['cache.default' => 'file', 'cache.stores.file.lock_path' => __FILE__]);

    $this->actingAs($admin, 'admin')->post(route('admin.news.reminders.test'), ['email' => $reader->email])
        ->assertRedirect(route('admin.news.index'))
        ->assertSessionHasErrors(['reminder' => 'Pengiriman pengingat belum bisa dimulai. Periksa izin tulis cache server.']);

    Exceptions::assertReported(ErrorException::class);
    Notification::assertNothingSent();
    $this->assertDatabaseHas('news_interests', ['user_id' => $reader->id, 'reminder_sent_at' => null]);
});

test('test reminder endpoint requires an admin', function (): void {
    Notification::fake();
    $this->post(route('admin.news.reminders.test'), ['email' => 'reader@example.test'])->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create(), 'crew')->post(route('admin.news.reminders.test'), ['email' => 'reader@example.test'])
        ->assertForbidden();
    Notification::assertNothingSent();
});

test('admin cannot send a test reminder without a valid recipient email', function (array $payload, string $message): void {
    Notification::fake();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin, 'admin')->post(route('admin.news.reminders.test'), $payload)
        ->assertSessionHasErrors(['email' => $message]);

    Notification::assertNothingSent();
})->with([
    'missing email' => [[], 'Isi email akun Crew yang akan menerima uji pengingat.'],
    'invalid email' => [['email' => 'not-an-email'], 'Masukkan alamat email yang valid.'],
]);
