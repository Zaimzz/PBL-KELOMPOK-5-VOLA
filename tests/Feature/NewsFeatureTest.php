<?php

use App\Models\NewsArticle;
use App\Models\User;
use App\Support\NewsRotation;
use Carbon\CarbonImmutable;
use Database\Seeders\NewsDemoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

test('daily rotation shows 65 articles without repeats before refilling the fifth day', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-12 12:00:00', 'Asia/Jakarta'));
    $author = User::factory()->eo()->create();
    $allIds = NewsArticle::factory()->count(65)->for($author, 'author')->create()->modelKeys();
    $rotation = app(NewsRotation::class);
    $seen = collect();

    for ($day = 0; $day < 4; $day++) {
        $this->travelTo(CarbonImmutable::parse('2026-12-12 12:00:00', 'Asia/Jakarta')->addDays($day));
        $ids = $rotation->daily()->pluck('id');
        expect($ids)->toHaveCount(15);
        expect($ids->intersect($seen))->toBeEmpty();
        expect($rotation->daily()->pluck('id')->all())->toBe($ids->all());
        $seen = $seen->merge($ids);
    }

    $remaining = collect($allIds)->diff($seen);
    $this->travelTo(CarbonImmutable::parse('2026-12-16 12:00:00', 'Asia/Jakarta'));
    $fifthDay = $rotation->daily()->pluck('id');
    expect($fifthDay)->toHaveCount(15);
    expect($fifthDay->unique())->toHaveCount(15);
    expect($fifthDay->take(5)->sort()->values()->all())->toBe($remaining->sort()->values()->all());
    expect($fifthDay->intersect($seen))->toHaveCount(10);
});

test('new articles fill an empty edition and a full edition remains stable until the next day', function () {
    $this->freezeTime();
    $rotation = app(NewsRotation::class);
    expect($rotation->daily())->toBeEmpty();
    $author = User::factory()->eo()->create();
    NewsArticle::factory()->count(15)->for($author, 'author')->create();
    $todayIds = $rotation->daily()->modelKeys();
    $new = NewsArticle::factory()->for($author, 'author')->create();
    expect($rotation->daily()->modelKeys())->toBe($todayIds);
    $this->travel(1)->days();
    expect($rotation->daily()->first()->id)->toBe($new->id);
});

test('small pools never duplicate cards and deleted or future articles are hidden', function () {
    $this->freezeTime();
    $author = User::factory()->eo()->create();
    $articles = NewsArticle::factory()->count(4)->for($author, 'author')->create();
    NewsArticle::factory()->for($author, 'author')->create(['published_at' => now()->addDays(3)]);
    $rotation = app(NewsRotation::class);
    expect($rotation->daily()->modelKeys())->toEqualCanonicalizing($articles->modelKeys());
    $articles->first()->delete();
    expect($rotation->daily())->toHaveCount(3);
    $this->travel(1)->days();
    expect($rotation->daily())->toHaveCount(3);
});

test('brand new news is prioritized even after a repeat cycle has already started', function () {
    $this->freezeTime();
    $author = User::factory()->eo()->create();
    NewsArticle::factory()->count(40)->for($author, 'author')->create();
    $rotation = app(NewsRotation::class);
    $rotation->daily();
    $this->travel(1)->days();
    $rotation->daily();
    $this->travel(1)->days();
    $rotation->daily();
    $new = NewsArticle::factory()->for($author, 'author')->create();
    $this->travel(1)->days();
    expect($rotation->daily()->first()->id)->toBe($new->id);
});

test('highlight uses open volunteer date including today through day 30 instead of the event date', function (int $offset, bool $highlighted) {
    $this->freezeTime();
    $article = NewsArticle::factory()->make(['activity_date' => today()->addDays(60), 'open_volunteer_date' => today()->addDays($offset)]);
    expect($article->isHighlighted(today()))->toBe($highlighted);
})->with([[-1, false], [0, true], [30, true], [31, false]]);

test('EO can create edit and remove their own news while ownership cannot be supplied by input', function () {
    Storage::fake('public');
    $eo = User::factory()->eo()->create();
    $other = User::factory()->eo()->create();
    $payload = ['title' => 'Kabar Festival', 'summary' => 'Persiapan festival kota.', 'body' => 'Rincian lengkap kegiatan.', 'activity_date' => '2027-01-03', 'open_volunteer_date' => '2026-12-31', 'user_id' => $other->id];

    $this->actingAs($eo, 'eo')->get(route('eo.news.create'))->assertOk();
    $this->post(route('eo.news.store'), $payload + ['cover_image' => UploadedFile::fake()->image('sampul.jpg')])->assertRedirect(route('eo.news.index'));
    $article = NewsArticle::sole();
    expect($article->user_id)->toBe($eo->id);
    $this->get(route('eo.news.index'))->assertOk()->assertSee('Kabar Festival');
    $this->get(route('eo.news.edit', $article))->assertOk();
    $this->put(route('eo.news.update', $article), array_merge($payload, ['title' => 'Kabar Terbaru']))->assertRedirect();
    expect($article->fresh()->title)->toBe('Kabar Terbaru');
    $this->delete(route('eo.news.destroy', $article))->assertRedirect();
    $this->assertSoftDeleted('news_articles', ['id' => $article->id]);
    $this->get(route('home', ['berita' => $article->id]))->assertOk()->assertDontSee('Kabar Terbaru');
});

test('EO cannot edit update or delete news belonging to another EO', function () {
    $eo = User::factory()->eo()->create();
    $article = NewsArticle::factory()->create();
    $this->actingAs($eo, 'eo')->get(route('eo.news.edit', $article))->assertForbidden();
    $this->put(route('eo.news.update', $article), ['title' => 'Intrusion', 'summary' => 'Text', 'body' => 'Text', 'activity_date' => '2027-01-01'])->assertForbidden();
    $this->delete(route('eo.news.destroy', $article))->assertForbidden();
    expect($article->fresh()->deleted_at)->toBeNull();
});

test('non EO roles cannot manage news', function (string $role) {
    $user = User::factory()->create(['role' => $role]);
    $this->actingAs($user)->get(route('eo.news.index'))->assertForbidden();
    $this->post(route('eo.news.store'), [])->assertForbidden();
})->with(['volunteer', 'admin']);

test('guest cannot manage news or register interest', function () {
    $article = NewsArticle::factory()->create();
    $this->get(route('eo.news.index'))->assertRedirect(route('login'));
    $this->post(route('news.interest', $article))->assertRedirect(route('login'));
    $this->assertDatabaseCount('news_interests', 0);
});

test('news validates fields and rejects cover URLs in favor of uploads', function () {
    $eo = User::factory()->eo()->create();
    $this->actingAs($eo, 'eo')->post(route('eo.news.store'), [
        'title' => str_repeat('a', 181), 'summary' => '', 'body' => '', 'activity_date' => 'invalid', 'cover_url' => 'javascript:alert(1)',
    ])->assertSessionHasErrors(['title', 'summary', 'body', 'activity_date', 'open_volunteer_date', 'cover_url']);
    $this->assertDatabaseCount('news_articles', 0);
});

test('interest is counted once per Crew account across repeated submissions', function () {
    $reader = User::factory()->create();
    $article = NewsArticle::factory()->create();
    $this->actingAs($reader, 'crew');
    $this->post(route('news.interest', $article))->assertRedirect(route('home', ['berita' => $article->id]).'#berita');
    $this->post(route('news.interest', $article))->assertRedirect();
    expect($article->interestedUsers()->count())->toBe(1);
    $this->get(route('home', ['berita' => $article->id]))->assertOk()->assertSee('1 orang tertarik')->assertSee('Kamu tertarik');
});

test('public news escapes content and only shows published articles', function () {
    $article = NewsArticle::factory()->create(['title' => '<script>alert(1)</script>', 'body' => '<img src=x onerror=alert(1)>']);
    $this->get(route('home', ['berita' => $article->id]))->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<img src=x onerror=alert(1)>', false);
    $future = NewsArticle::factory()->create(['published_at' => now()->addDays(2)]);
    $this->get(route('home', ['berita' => $future->id]))->assertOk()->assertDontSee($future->title);
});

test('admin can simulate dates revisit an edition and reset to the actual date', function () {
    $this->freezeTime();
    $admin = User::factory()->admin()->create();
    $author = User::factory()->eo()->create();
    NewsArticle::factory()->count(20)->for($author, 'author')->create();
    $this->actingAs($admin, 'admin')->get(route('admin.news-date.index'))->assertOk();
    $first = app(NewsRotation::class)->daily()->modelKeys();
    $this->put(route('admin.news-date.update'), ['simulated_date' => today()->addDay()->toDateString()])->assertRedirect();
    $this->get(route('admin.news-date.index'))->assertOk();
    expect(app(NewsRotation::class)->date()->toDateString())->toBe(today()->addDay()->toDateString());
    $this->put(route('admin.news-date.update'), ['simulated_date' => today()->toDateString()])->assertRedirect();
    expect(app(NewsRotation::class)->daily()->modelKeys())->toBe($first);
    $this->put(route('admin.news-date.update'), ['simulated_date' => null])->assertRedirect();
    expect(DB::table('news_rotation_settings')->value('simulated_date'))->toBeNull();
    $this->put(route('admin.news-date.update'), ['simulated_date' => 'bad-date'])->assertSessionHasErrors('simulated_date');
});

test('non admins cannot change the simulated date', function (string $role) {
    $user = User::factory()->create(['role' => $role]);
    $this->actingAs($user)->get(route('admin.news-date.index'))->assertForbidden();
    $this->put(route('admin.news-date.update'), ['simulated_date' => '2027-01-01'])->assertForbidden();
    expect(DB::table('news_rotation_settings')->value('simulated_date'))->toBeNull();
})->with(['eo', 'volunteer']);

test('landing displays at most fifteen news cards with interest badges and highlights', function () {
    $this->freezeTime();
    $author = User::factory()->eo()->create();
    NewsArticle::factory()->count(20)->for($author, 'author')->create();
    $response = $this->get(route('home'))->assertOk()->assertSee('Berita & Kegiatan', false)->assertSee('orang tertarik')->assertSee('Open volunteer 5 hari lagi')->assertDontSee('Pusat Wawasan Crew Event');
    expect(substr_count($response->getContent(), 'data-news-id='))->toBe(15);
});

test('only news with open volunteer within thirty days receives the highlight border class', function () {
    $this->freezeTime();
    $highlighted = NewsArticle::factory()->create(['open_volunteer_date' => today()->addDays(10)]);
    $regular = NewsArticle::factory()->create(['open_volunteer_date' => today()->addDays(45)]);

    $html = $this->get(route('home'))->assertOk()->getContent();
    preg_match('/<article(?=[^>]*data-news-id="'.$highlighted->id.'")(?=[^>]*class="[^"]*\bnews-card-highlight\b)[^>]*>/', $html, $highlightedCard);
    preg_match('/<article(?=[^>]*data-news-id="'.$regular->id.'")[^>]*>/', $html, $regularCard);

    expect($highlightedCard)->not->toBeEmpty()
        ->and($regularCard)->not->toBeEmpty()
        ->and($regularCard[0])->not->toContain('news-card-highlight');
});

test('demo seeder is repeatable and supplies sixty five news articles and actual interest records', function () {
    $this->seed(NewsDemoSeeder::class);
    $this->seed(NewsDemoSeeder::class);
    $this->assertDatabaseCount('news_articles', 65);
    expect(NewsArticle::query()->whereNotNull('demo_key')->count())->toBe(65);
    expect(DB::table('news_interests')->count())->toBeGreaterThan(0);
    expect(NewsArticle::whereNull('open_volunteer_date')->count())->toBe(0);
    expect(NewsArticle::whereColumn('open_volunteer_date', '>=', 'activity_date')->count())->toBe(0);
});

test('open volunteer countdown shows the actual remaining days', function (int $offset, string $label) {
    $this->freezeTime();
    $article = NewsArticle::factory()->create(['open_volunteer_date' => today()->addDays($offset), 'activity_date' => today()->addDays(90)]);

    $this->get(route('home', ['berita' => $article->id]))->assertOk()->assertSee($label)->assertSee('Hari Acara')->assertSee('Hari Open Volunteer');
})->with([[0, 'Open volunteer hari ini'], [1, 'Open volunteer besok'], [7, 'Open volunteer 7 hari lagi'], [30, 'Open volunteer 30 hari lagi'], [31, 'Open volunteer 31 hari lagi']]);

test('news disappears after open volunteer day but its approval remains visible to its EO', function () {
    $this->freezeTime();
    $article = NewsArticle::factory()->create(['open_volunteer_date' => today()]);
    $rotation = app(NewsRotation::class);
    expect($rotation->daily()->modelKeys())->toContain($article->id);
    $this->get(route('home', ['berita' => $article->id]))->assertOk()->assertSee('data-news-id="'.$article->id.'"', false);

    $this->travel(1)->days();
    expect($rotation->daily())->toBeEmpty();
    $this->get(route('home'))->assertOk()->assertDontSee($article->title);
    $this->get(route('home', ['berita' => $article->id]))->assertOk()->assertDontSee('data-news-id="'.$article->id.'"', false);
    $this->actingAs(User::factory()->create(), 'crew')->post(route('news.interest', $article))->assertNotFound();
    $this->assertDatabaseCount('news_interests', 0);

    $this->actingAs($article->author, 'eo')->get(route('eo.news.index'))->assertOk()->assertSee($article->title)->assertSee('Disetujui')->assertSee('Selesai');
    $this->get(route('eo.news.edit', $article))->assertForbidden();
    $this->assertDatabaseHas('news_articles', ['id' => $article->id, 'deleted_at' => null]);
});

test('an expired news item is removed even if it was already selected for the current edition', function () {
    $this->freezeTime();
    $article = NewsArticle::factory()->create();
    $rotation = app(NewsRotation::class);
    expect($rotation->daily())->toHaveCount(1);
    $article->update(['open_volunteer_date' => today()->subDay()]);

    expect($rotation->daily())->toBeEmpty();
    $this->get(route('home', ['berita' => $article->id]))->assertOk()->assertDontSee('data-news-id="'.$article->id.'"', false);
});

test('date simulation affects countdown and expiry on all public news views', function () {
    $this->freezeTime();
    $article = NewsArticle::factory()->create(['open_volunteer_date' => today()->addDays(7)]);
    DB::table('news_rotation_settings')->where('id', 1)->update(['simulated_date' => today()->addDays(6)->toDateString()]);
    $this->get(route('home', ['berita' => $article->id]))->assertOk()->assertSee('Open volunteer besok');

    DB::table('news_rotation_settings')->where('id', 1)->update(['simulated_date' => today()->addDays(8)->toDateString()]);
    $this->get(route('home', ['berita' => $article->id]))->assertOk()->assertDontSee('data-news-id="'.$article->id.'"', false);
    expect(app(NewsRotation::class)->daily())->toBeEmpty();
});

test('EO is forbidden from interest in their own news and news by other organizers', function (bool $ownArticle) {
    $eo = User::factory()->eo()->create();
    $article = $ownArticle ? NewsArticle::factory()->for($eo, 'author')->create() : NewsArticle::factory()->create();

    $this->actingAs($eo, 'eo')->post(route('news.interest', $article))->assertForbidden();
    $this->get(route('home', ['berita' => $article->id]))->assertOk()->assertSee('Tertarik khusus Crew');
    $this->assertDatabaseCount('news_interests', 0);
})->with([true, false]);

test('admin accounts cannot register crew interest', function () {
    $article = NewsArticle::factory()->create();
    $this->actingAs(User::factory()->admin()->create(), 'admin')->post(route('news.interest', $article))->assertForbidden();
    $this->assertDatabaseCount('news_interests', 0);
});

test('guest interest prompts login and returns to the news after login', function () {
    $article = NewsArticle::factory()->create();
    expect(Route::has('news.show'))->toBeFalse();
    $this->get(route('home', ['berita' => $article->id]))->assertOk()->assertSee(route('login', ['berita' => $article->id]), false);
    $this->get(route('login', ['berita' => $article->id]))->assertOk()->assertSessionHas('url.intended', route('home', ['berita' => $article->id]).'#berita');
});

test('Crew can revisit saved news from the dedicated list and expired articles disappear', function () {
    $this->freezeTime();
    $crew = User::factory()->create();
    $active = NewsArticle::factory()->create();
    $expired = NewsArticle::factory()->create(['open_volunteer_date' => today()->subDay()]);
    $active->interestedUsers()->attach($crew, ['created_at' => now()]);
    $expired->interestedUsers()->attach($crew, ['created_at' => now()]);

    $this->actingAs($crew)->get(route('crew.news.interested'))
        ->assertOk()->assertSee($active->title)->assertSee(route('home', ['berita' => $active->id]), false)->assertDontSee($expired->title);
});

test('Crew can open an interested article from their list even when it is outside todays rotation', function () {
    $this->freezeTime();
    $crew = User::factory()->create();
    $articles = NewsArticle::factory()->count(16)->create();
    $todaysIds = app(NewsRotation::class)->daily()->modelKeys();
    $savedOutsideRotation = $articles->first(fn (NewsArticle $article): bool => ! in_array($article->id, $todaysIds, true));
    expect($savedOutsideRotation)->not->toBeNull();
    $savedOutsideRotation->interestedUsers()->attach($crew, ['created_at' => now()]);

    $response = $this->actingAs($crew)->get(route('home', ['berita' => $savedOutsideRotation->id]))->assertOk();
    expect(substr_count($response->getContent(), 'data-news-id='))->toBe(15);
    $response->assertSee('selected === '.$savedOutsideRotation->id, false)->assertSee($savedOutsideRotation->title);
});

test('password login restores the requested article popup after authentication', function () {
    $this->freezeTime();
    $crew = User::factory()->create(['email' => 'popup-return@example.test', 'password' => bcrypt('password')]);
    $article = NewsArticle::factory()->create();
    $popupUrl = route('home', ['berita' => $article->id]).'#berita';
    $this->get(route('login', ['berita' => $article->id]))->assertSessionHas('url.intended', $popupUrl);

    $this->post(route('login'), ['email' => $crew->email, 'password' => 'password', 'role' => 'volunteer'])
        ->assertRedirect($popupUrl);
    $this->assertAuthenticatedAs($crew);
});

test('the interest confirmation follows the active news date', function (string $newsDate, string $message): void {
    $this->travelTo('2026-12-25 12:00:00');
    DB::table('news_rotation_settings')->where('id', 1)->update(['simulated_date' => $newsDate]);
    $article = NewsArticle::factory()->create(['published_at' => '2026-12-20 10:00:00', 'open_volunteer_date' => '2026-12-26']);

    $this->actingAs(User::factory()->create(), 'crew')->post(route('news.interest', $article))
        ->assertSessionHas('success', 'Berhasil! Ketertarikanmu sudah tercatat. '.$message);
})->with([
    'H-1' => ['2026-12-25', 'Email pengingat akan dikirim H-1 open volunteer.'],
    'opening day' => ['2026-12-26', 'H-1 open volunteer sudah terlewati, jadi tidak ada email pengingat.'],
]);

test('interest on open volunteer day only displays a browser notification without sending email', function () {
    $this->freezeTime();
    Notification::fake();
    $article = NewsArticle::factory()->create(['open_volunteer_date' => today()]);
    $this->actingAs(User::factory()->create())->post(route('news.interest', $article))
        ->assertRedirect(route('home', ['berita' => $article->id]).'#berita')->assertSessionHas('success', 'Berhasil! Ketertarikanmu sudah tercatat. H-1 open volunteer sudah terlewati, jadi tidak ada email pengingat.');

    $this->assertDatabaseCount('news_interests', 1);
    Notification::assertNothingSent();
});

test('EO uploads are converted to real WebP and replacing or deleting a cover cleans storage', function () {
    Storage::fake('public');
    $eo = User::factory()->eo()->create();
    $payload = ['title' => 'Kabar Sampul', 'summary' => 'Ringkasan berita.', 'body' => 'Isi lengkap berita.', 'activity_date' => '2027-02-01', 'open_volunteer_date' => '2027-01-01'];
    $this->actingAs($eo, 'eo')->post(route('eo.news.store'), $payload + ['cover_image' => UploadedFile::fake()->image('sampul.png', 1800, 900)])
        ->assertSessionHasNoErrors()->assertRedirect(route('eo.news.index'));
    $article = NewsArticle::sole();
    $oldPath = $article->cover_path;
    expect($oldPath)->toStartWith('news/')->toEndWith('.webp');
    expect(getimagesizefromstring(Storage::disk('public')->get($oldPath)))
        ->toMatchArray([0 => 1600, 1 => 800, 'mime' => 'image/webp']);

    $this->put(route('eo.news.update', $article), $payload)->assertRedirect();
    expect($article->fresh()->cover_path)->toBe($oldPath);
    $this->put(route('eo.news.update', $article), $payload + ['cover_image' => UploadedFile::fake()->image('baru.jpg')])->assertRedirect();
    $newPath = $article->fresh()->cover_path;
    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($newPath);

    $this->delete(route('eo.news.destroy', $article))->assertRedirect();
    Storage::disk('public')->assertMissing($newPath);
});

test('EO news rejects non images disguised images unsupported images and files larger than two MB', function (string $kind) {
    Storage::fake('public');
    $image = match ($kind) {
        'oversized' => UploadedFile::fake()->image('besar.png')->size(2049),
        'svg' => UploadedFile::fake()->createWithContent('gambar.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
        'disguised' => UploadedFile::fake()->createWithContent('gambar.jpg', '%PDF-1.4 fake image'),
        default => UploadedFile::fake()->create('video.mp4', 100, 'video/mp4'),
    };
    $payload = ['title' => 'Kabar', 'summary' => 'Ringkasan', 'body' => 'Isi', 'activity_date' => '2027-02-01', 'open_volunteer_date' => '2027-01-01', 'cover_image' => $image];

    $this->actingAs(User::factory()->eo()->create(), 'eo')->post(route('eo.news.store'), $payload)->assertSessionHasErrors('cover_image');
    $this->assertDatabaseCount('news_articles', 0);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
})->with(['oversized', 'svg', 'disguised', 'video']);

test('open volunteer cannot be scheduled after the event', function () {
    $this->actingAs(User::factory()->eo()->create(), 'eo')->post(route('eo.news.store'), [
        'title' => 'Kabar', 'summary' => 'Ringkasan', 'body' => 'Isi', 'activity_date' => '2027-01-01', 'open_volunteer_date' => '2027-01-02',
    ])->assertSessionHasErrors(['open_volunteer_date' => 'Tanggal open volunteer harus sebelum atau sama dengan hari acara.']);
    $this->assertDatabaseCount('news_articles', 0);
});
