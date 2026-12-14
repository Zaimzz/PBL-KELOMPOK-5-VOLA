<?php

use App\Enums\NewsStatus;
use App\Enums\UserStatus;
use App\Models\NewsArticle;
use App\Models\User;
use App\Notifications\OpenVolunteerReminder;
use Carbon\CarbonImmutable;
use Illuminate\Mail\Transport\ResendTransport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

test('H minus one reminder goes only to interested active crew and is never resent', function () {
    $this->freezeTime();
    Notification::fake();
    $article = NewsArticle::factory()->create(['open_volunteer_date' => today()->addDay()]);
    $reader = User::factory()->create();
    $eo = User::factory()->eo()->create();
    $suspended = User::factory()->create(['status' => UserStatus::Suspended]);
    $unverified = User::factory()->unverified()->create();
    $article->interestedUsers()->attach([$reader->id, $eo->id, $suspended->id, $unverified->id], ['created_at' => now()->subDays(4)]);

    $this->artisan('news:send-volunteer-reminders')->assertSuccessful();
    $this->artisan('news:send-volunteer-reminders')->assertSuccessful();

    Notification::assertSentTo($reader, OpenVolunteerReminder::class, function (OpenVolunteerReminder $notification, array $channels) use ($article): bool {
        return $notification->article->is($article) && $channels === ['mail'];
    });
    Notification::assertCount(1);
    expect(DB::table('news_interests')->where('user_id', $reader->id)->value('reminder_sent_at'))->not->toBeNull();
    expect(DB::table('news_interests')->whereIn('user_id', [$eo->id, $suspended->id, $unverified->id])->whereNotNull('reminder_sent_at')->count())->toBe(0);
});

test('reminders skip other dates expired deleted and unpublished news', function () {
    $this->freezeTime();
    Notification::fake();
    $reader = User::factory()->create();
    $articles = NewsArticle::factory()->count(5)->sequence(
        ['open_volunteer_date' => today()->subDay()],
        ['open_volunteer_date' => today()],
        ['open_volunteer_date' => today()->addDays(2)],
        ['open_volunteer_date' => today()->addDay(), 'published_at' => now()->addHours(2)],
        ['open_volunteer_date' => today()->addDay(), 'deleted_at' => now()],
    )->create();
    foreach ($articles as $article) {
        $article->interestedUsers()->attach($reader, ['created_at' => now()]);
    }

    $this->artisan('news:send-volunteer-reminders')->assertSuccessful();

    Notification::assertNothingSent();
    expect(DB::table('news_interests')->whereNotNull('reminder_sent_at')->count())->toBe(0);
});

test('scheduled reminders follow the active news date and only include published news', function (string $actualDate): void {
    $this->travelTo($actualDate.' 12:00:00');
    Notification::fake();
    DB::table('news_rotation_settings')->where('id', 1)->update(['simulated_date' => '2026-12-24']);
    $reader = User::factory()->create();
    $articles = NewsArticle::factory()->count(3)->sequence(
        ['open_volunteer_date' => '2026-12-25', 'published_at' => '2026-12-19 08:00:00'],
        ['open_volunteer_date' => today()->addDay(), 'published_at' => '2026-12-19 08:00:00'],
        ['open_volunteer_date' => '2026-12-25', 'published_at' => '2026-12-25 09:00:00'],
    )->create();
    foreach ($articles as $article) {
        $article->interestedUsers()->attach($reader, ['created_at' => now()]);
    }

    $this->artisan('news:send-volunteer-reminders')->assertSuccessful();

    Notification::assertSentTo($reader, OpenVolunteerReminder::class, function (OpenVolunteerReminder $notification) use ($articles, $reader): bool {
        $mail = $notification->toMail($reader);

        return $notification->article->is($articles->first())
            && $notification->testDate === null
            && str_starts_with($mail->subject, 'Pengingat H-1 open volunteer')
            && str_contains(implode(' ', $mail->introLines), '24 Desember 2026 (simulasi)');
    });
    Notification::assertCount(1);
    $this->assertDatabaseHas('news_interests', [
        'news_article_id' => $articles->first()->id,
        'reminder_sent_at' => now(),
    ]);
})->with(['forward' => '2026-12-20', 'backward' => '2026-12-25']);

test('volunteer reminders skip draft pending rejected and taken down news', function () {
    $this->freezeTime();
    Notification::fake();
    $reader = User::factory()->create();
    foreach ([NewsStatus::Draft, NewsStatus::PendingReview, NewsStatus::Rejected, NewsStatus::TakenDown] as $status) {
        $article = NewsArticle::factory()->create(['status' => $status, 'open_volunteer_date' => today()->addDay()]);
        $article->interestedUsers()->attach($reader, ['created_at' => now()]);
    }
    $this->artisan('news:send-volunteer-reminders')->assertSuccessful();
    Notification::assertNothingSent();
    expect(DB::table('news_interests')->whereNotNull('reminder_sent_at')->count())->toBe(0);
});

test('a failed reminder remains pending and is retried on the next run', function () {
    $this->freezeTime();
    Exceptions::fake();
    $article = NewsArticle::factory()->create(['open_volunteer_date' => today()->addDay()]);
    $reader = User::factory()->create();
    $article->interestedUsers()->attach($reader, ['created_at' => now()]);
    Notification::shouldReceive('send')->once()->andThrow(new RuntimeException('Mail transport unavailable'));

    $this->artisan('news:send-volunteer-reminders')->assertFailed();
    expect(DB::table('news_interests')->value('reminder_sent_at'))->toBeNull();
    Exceptions::assertReported(RuntimeException::class);

    Notification::fake();
    $this->artisan('news:send-volunteer-reminders')->assertSuccessful();
    Notification::assertSentToTimes($reader, OpenVolunteerReminder::class, 1);
    expect(DB::table('news_interests')->value('reminder_sent_at'))->not->toBeNull();
});

test('reminder email contains the news title both dates and the public news link', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-12 12:00:00', 'Asia/Jakarta'));
    $article = NewsArticle::factory()->make(['id' => 12, 'title' => 'Festival Kota', 'open_volunteer_date' => '2026-12-13', 'activity_date' => '2026-12-25']);
    $reader = User::factory()->make(['name' => 'Crew Vola']);
    $mail = (new OpenVolunteerReminder($article))->toMail($reader);

    expect($mail->subject)->toBe('Besok open volunteer: Festival Kota');
    expect($mail->greeting)->toBe('Halo, Crew Vola!');
    expect(implode(' ', $mail->introLines))->toContain('12 Desember 2026', '13 Desember 2026', '25 Desember 2026');
    expect($mail->actionUrl)->toBe(route('home', ['berita' => $article->id]).'#berita');
});

test('Laravel can create the Resend transport without making an API request', function () {
    config(['services.resend.key' => 're_test_local_transport_check']);

    expect(Mail::mailer('resend')->getSymfonyTransport())
        ->toBeInstanceOf(ResendTransport::class);
});

test('test reminder requires a matching date and recipient before sending any mail', function (array $options): void {
    Notification::fake();

    $this->artisan('news:send-volunteer-reminders', $options)->assertExitCode(2);

    Notification::assertNothingSent();
})->with([
    'date without recipient' => [['--test-date' => '2026-12-16']],
    'recipient without date' => [['--email' => 'crew@example.test']],
    'invalid date' => [['--test-date' => 'not-a-date', '--email' => 'crew@example.test']],
    'invalid recipient' => [['--test-date' => '2026-12-16', '--email' => 'not-an-email']],
]);

test('test reminder email states the simulated date and is clearly labeled', function (): void {
    $article = NewsArticle::factory()->make(['open_volunteer_date' => '2026-12-17']);
    $reader = User::factory()->make();

    $mail = (new OpenVolunteerReminder($article, CarbonImmutable::parse('2026-12-16')))->toMail($reader);

    expect($mail->subject)->toStartWith('[Uji Coba]');
    expect(implode(' ', $mail->introLines))->toContain('tanggal simulasi 16 Desember 2026', '17 Desember 2026');
});
