<?php

use App\Enums\NewsStatus;
use App\Models\NewsArticle;
use App\Models\OrganizerProfile;
use App\Models\User;
use App\Support\NewsRotation;

test('each admin news table shows five rows with its own pagination and preserves carousel order', function (): void {
    $this->freezeTime();
    $admin = User::factory()->admin()->create();
    $eo = User::factory()->eo()->create();
    NewsArticle::factory()->count(17)->for($eo, 'author')->create();
    NewsArticle::factory()->count(11)->pendingReview()->for($eo, 'author')->create();
    $dailyIds = app(NewsRotation::class)->daily()->modelKeys();

    $response = $this->actingAs($admin, 'admin')->get(route('admin.news.index'))
        ->assertOk()->assertSee('15 berita pilihan hari ini');

    foreach (['articles' => 15, 'pendingArticles' => 11, 'publishedArticles' => 17] as $variable => $total) {
        $paginator = $response->viewData($variable);
        expect($paginator->count())->toBe(5);
        expect($paginator->total())->toBe($total);
    }
    expect($response->viewData('articles')->lastPage())->toBe(3);
    expect($response->viewData('articles')->getCollection()->modelKeys())->toBe(array_slice($dailyIds, 0, 5));

    $next = $this->get(route('admin.news.index', ['daily_page' => 2, 'review_page' => 3, 'published_page' => 4]))->assertOk();

    expect($next->viewData('articles')->getCollection()->modelKeys())->toBe(array_slice($dailyIds, 5, 5));
    expect($next->viewData('pendingArticles')->count())->toBe(1);
    expect($next->viewData('publishedArticles')->count())->toBe(2);
    expect($next->viewData('articles')->nextPageUrl())->toContain('daily_page=3', 'review_page=3', 'published_page=4');
    expect($next->viewData('pendingArticles')->previousPageUrl())->toContain('daily_page=2', 'review_page=2', 'published_page=4');
    expect(app(NewsRotation::class)->daily()->modelKeys())->toBe($dailyIds);
});

test('published news sorting applies before pagination and toggles both ways', function (string $column, array $values): void {
    $this->freezeTime();
    $admin = User::factory()->admin()->create();
    $eo = User::factory()->eo()->create();
    $articles = collect($values)->map(fn (mixed $value): NewsArticle => NewsArticle::factory()->for($eo, 'author')->create([$column => $value]));
    $expectedAscending = [$articles[1]->id, $articles[5]->id, $articles[3]->id, $articles[2]->id, $articles[4]->id];
    $expectedDescending = [$articles[0]->id, $articles[4]->id, $articles[2]->id, $articles[3]->id, $articles[5]->id];

    $ascending = $this->actingAs($admin, 'admin')->get(route('admin.news.index', [
        'published_sort' => $column, 'published_direction' => 'asc',
    ]))->assertOk();
    expect($ascending->viewData('publishedArticles')->getCollection()->modelKeys())->toBe($expectedAscending);

    $descending = $this->get(route('admin.news.index', [
        'published_sort' => $column, 'published_direction' => 'desc',
    ]))->assertOk();
    expect($descending->viewData('publishedArticles')->getCollection()->modelKeys())->toBe($expectedDescending);
})->with([
    'title alphabetically ignoring case' => ['title', ['Zulu', 'alpha', 'Delta', 'charlie', 'Echo', 'Bravo']],
    'activity date from nearest to furthest' => ['activity_date', ['2027-06-06', '2027-01-01', '2027-04-04', '2027-03-03', '2027-05-05', '2027-02-02']],
    'open volunteer date from nearest to furthest' => ['open_volunteer_date', ['2027-06-06', '2027-01-01', '2027-04-04', '2027-03-03', '2027-05-05', '2027-02-02']],
]);

test('both review and published tables sort numerically by ID', function (string $table, string $variable): void {
    $this->freezeTime();
    $admin = User::factory()->admin()->create();
    $eo = User::factory()->eo()->create();
    $status = $table === 'review' ? NewsStatus::PendingReview : NewsStatus::Approved;
    $articles = NewsArticle::factory()->count(7)->for($eo, 'author')->create(['status' => $status]);

    $ascending = $this->actingAs($admin, 'admin')->get(route('admin.news.index', [
        $table.'_sort' => 'id', $table.'_direction' => 'asc',
    ]))->assertOk();
    expect($ascending->viewData($variable)->getCollection()->modelKeys())->toBe($articles->take(5)->modelKeys());

    $descending = $this->get(route('admin.news.index', [
        $table.'_sort' => 'id', $table.'_direction' => 'desc', $table.'_page' => 2,
    ]))->assertOk();
    expect($descending->viewData($variable)->getCollection()->modelKeys())->toBe([$articles[1]->id, $articles[0]->id]);
})->with([
    'review queue' => ['review', 'pendingArticles'],
    'published list' => ['published', 'publishedArticles'],
]);

test('review queue sorts news titles organization names and EO emails using displayed values', function (string $column, array $ascendingPositions): void {
    $this->freezeTime();
    $admin = User::factory()->admin()->create();
    $zulu = User::factory()->eo()->create(['name' => 'First User', 'email' => 'middle@example.test']);
    OrganizerProfile::factory()->for($zulu)->create(['organization_name' => 'Zulu Organisasi']);
    $alpha = User::factory()->eo()->create(['name' => 'Second User', 'email' => 'zulu@example.test']);
    OrganizerProfile::factory()->for($alpha)->create(['organization_name' => 'alpha Organisasi']);
    $fallback = User::factory()->eo()->create(['name' => 'Bravo Tanpa Profil', 'email' => 'alpha@example.test']);
    $articles = collect([
        NewsArticle::factory()->pendingReview()->for($zulu, 'author')->create(['title' => 'charlie Berita']),
        NewsArticle::factory()->pendingReview()->for($alpha, 'author')->create(['title' => 'Alpha Berita']),
        NewsArticle::factory()->pendingReview()->for($fallback, 'author')->create(['title' => 'Bravo Berita']),
    ]);
    $expected = collect($ascendingPositions)->map(fn (int $position): int => $articles[$position]->id)->all();

    $ascending = $this->actingAs($admin, 'admin')->get(route('admin.news.index', [
        'review_sort' => $column, 'review_direction' => 'asc',
    ]))->assertOk();
    expect($ascending->viewData('pendingArticles')->getCollection()->modelKeys())->toBe($expected);
    expect($ascending->viewData('pendingArticles')->first()->author->id)
        ->toBe($articles[$ascendingPositions[0]]->user_id);

    $descending = $this->get(route('admin.news.index', ['review_sort' => $column, 'review_direction' => 'desc']))->assertOk();
    expect($descending->viewData('pendingArticles')->getCollection()->modelKeys())->toBe(array_reverse($expected));
})->with([
    'title' => ['title', [1, 2, 0]],
    'EO name including fallback' => ['eo', [1, 2, 0]],
    'EO email' => ['email', [2, 0, 1]],
]);

test('status ordering uses the displayed status and includes the opening day as Tayang', function (): void {
    $this->freezeTime();
    $admin = User::factory()->admin()->create();
    $eo = User::factory()->eo()->create();
    $live = NewsArticle::factory()->for($eo, 'author')->create(['open_volunteer_date' => today()]);
    $finished = NewsArticle::factory()->for($eo, 'author')->create(['open_volunteer_date' => today()->subDay()]);
    $takenDown = NewsArticle::factory()->for($eo, 'author')->create(['status' => NewsStatus::TakenDown]);

    $ascending = $this->actingAs($admin, 'admin')->get(route('admin.news.index', [
        'published_sort' => 'status', 'published_direction' => 'asc',
    ]))->assertOk();
    expect($ascending->viewData('publishedArticles')->getCollection()->modelKeys())->toBe([$takenDown->id, $finished->id, $live->id]);

    $descending = $this->get(route('admin.news.index', ['published_sort' => 'status', 'published_direction' => 'desc']))->assertOk();
    expect($descending->viewData('publishedArticles')->getCollection()->modelKeys())->toBe([$live->id, $finished->id, $takenDown->id]);
});

test('sort controls reset only their own table page and retain the other table state', function (): void {
    $this->freezeTime();
    $admin = User::factory()->admin()->create();
    $eo = User::factory()->eo()->create();
    NewsArticle::factory()->count(11)->for($eo, 'author')->create();
    NewsArticle::factory()->count(11)->pendingReview()->for($eo, 'author')->create();
    $response = $this->actingAs($admin, 'admin')->get(route('admin.news.index', [
        'review_page' => 2, 'published_page' => 2, 'daily_page' => 2,
        'review_sort' => 'title', 'review_direction' => 'asc', 'published_sort' => 'id', 'published_direction' => 'desc',
    ]))->assertOk();
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
    $xpath = new DOMXPath($document);
    $link = $xpath->query('//table[@aria-label="Antrean Tinjauan"]//a[@aria-label="Urutkan Berita menurun"]')->item(0);
    parse_str(parse_url($link->getAttribute('href'), PHP_URL_QUERY), $query);

    expect($query)->not->toHaveKey('review_page');
    expect($query)->toMatchArray([
        'review_sort' => 'title', 'review_direction' => 'desc', 'published_page' => '2', 'daily_page' => '2',
        'published_sort' => 'id', 'published_direction' => 'desc',
    ]);
    expect($xpath->query('//table[@aria-label="Antrean Tinjauan"]//th[@aria-sort="ascending"]')->length)->toBe(1);
});

test('invalid sorting and pagination inputs are rejected before querying news', function (array $query, string $error): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin, 'admin')->getJson(route('admin.news.index', $query))
        ->assertUnprocessable()->assertJsonValidationErrors($error);

    $this->assertDatabaseCount('news_articles', 0);
})->with([
    'unknown column' => [['published_sort' => 'password'], 'published_sort'],
    'SQL column injection' => [['review_sort' => 'id desc; drop table users'], 'review_sort'],
    'SQL direction injection' => [['published_direction' => 'asc nulls last'], 'published_direction'],
    'array direction' => [['review_direction' => ['asc']], 'review_direction'],
    'page zero' => [['daily_page' => 0], 'daily_page'],
    'negative page' => [['review_page' => -2], 'review_page'],
    'invalid page' => [['published_page' => 'two'], 'published_page'],
]);

test('each admin news table renders a cover thumbnail beside every article', function (): void {
    $this->freezeTime();
    $admin = User::factory()->admin()->create();
    $approved = NewsArticle::factory()->create(['title' => 'Berita Tayang']);
    $pending = NewsArticle::factory()->pendingReview()->create(['title' => 'Berita Tinjauan']);

    $response = $this->actingAs($admin, 'admin')->get(route('admin.news.index'))->assertOk();
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
    $xpath = new DOMXPath($document);

    foreach (['Berita pilihan hari ini' => $approved, 'Antrean Tinjauan' => $pending, 'Daftar Berita' => $approved] as $table => $article) {
        $images = $xpath->query('//table[@aria-label="'.$table.'"]/tbody/tr/td//img');
        expect($images->length)->toBe(1);
        expect($images->item(0)->getAttribute('src'))->toBe($article->cover_image_url);
    }
});
