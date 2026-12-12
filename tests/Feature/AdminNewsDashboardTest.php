<?php

use App\Enums\NewsStatus;
use App\Models\NewsArticle;
use App\Models\User;

test('admin news menu follows active events and counts only pending reviews', function (): void {
    $admin = User::factory()->admin()->create();
    NewsArticle::factory()->count(2)->pendingReview()->create();
    NewsArticle::factory()->draft()->create();
    NewsArticle::factory()->rejected()->create();
    NewsArticle::factory()->create();

    $response = $this->actingAs($admin, 'admin')->get(route('admin.dashboard'))->assertOk();
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
    $xpath = new DOMXPath($document);
    $link = $xpath->query('//nav//a[@href="'.route('admin.news.index').'"]')->item(0);

    expect($link)->not->toBeNull();
    expect($link->previousElementSibling->getAttribute('href'))->toBe(route('admin.active-events.index'));
    expect($xpath->query('.//span[@aria-label="2 berita menunggu tinjauan"]', $link)->length)->toBe(1);
});

test('newly submitted news appears in admin action queue even after the dashboard is cached', function (): void {
    $this->freezeTime();
    $admin = User::factory()->admin()->create();
    $eo = User::factory()->eo()->create();
    $article = NewsArticle::factory()->draft()->for($eo, 'author')->create(['title' => 'Kabar Festival Baru']);
    $this->actingAs($admin, 'admin')->get(route('admin.dashboard'))->assertOk()->assertViewHas('pendingNewsCount', 0);

    $this->actingAs($eo, 'eo')->post(route('eo.news.submit', $article))->assertRedirect(route('eo.news.index'));
    $response = $this->actingAs($admin, 'admin')->get(route('admin.dashboard'))->assertOk()
        ->assertViewHas('pendingNewsCount', 1)->assertSee('Pengajuan Berita')->assertSee('Kabar Festival Baru');
    $action = $response->viewData('actionRequired')->firstWhere('type', 'news');

    expect($action['title'])->toBe('Kabar Festival Baru');
    expect($action['subtitle'])->toBe('Penyelenggara: '.$eo->name);
    expect($action['action_link'])->toBe(route('admin.news.index', ['selected' => $article->id]));
    expect($response->getContent())->toContain('1 berita menunggu tinjauan');
});

test('reviewed news immediately leaves action queue and sidebar count', function (string $decision, array $payload): void {
    $admin = User::factory()->admin()->create();
    $article = NewsArticle::factory()->pendingReview()->create();
    $this->actingAs($admin, 'admin')->get(route('admin.dashboard'))->assertOk()->assertViewHas('pendingNewsCount', 1);

    $this->post(route('admin.news.'.$decision, $article), $payload)->assertRedirect(route('admin.news.index'));
    $response = $this->get(route('admin.dashboard'))->assertOk()->assertViewHas('pendingNewsCount', 0)
        ->assertDontSee('berita menunggu tinjauan')->assertDontSee('Pengajuan Berita');

    expect($response->viewData('actionRequired')->where('type', 'news'))->toHaveCount(0);
    expect($article->fresh()->status)->toBe($decision === 'approve' ? NewsStatus::Approved : NewsStatus::Rejected);
})->with([
    'approval' => ['approve', []],
    'rejection' => ['reject', ['rejection_reason' => 'Lengkapi persyaratan volunteer.']],
]);

test('dashboard review link opens selected news even outside the first review page', function (): void {
    $admin = User::factory()->admin()->create();
    $eo = User::factory()->eo()->create();
    NewsArticle::factory()->count(5)->pendingReview()->for($eo, 'author')->create(['submitted_at' => now()->subHour()]);
    $article = NewsArticle::factory()->pendingReview()->for($eo, 'author')->create(['title' => 'Berita di halaman berikutnya']);

    $response = $this->actingAs($admin, 'admin')->get(route('admin.news.index', ['selected' => $article->id]))->assertOk();

    expect($response->viewData('pendingArticles')->count())->toBe(5);
    expect($response->viewData('pendingArticles')->contains('id', $article->id))->toBeFalse();
    expect($response->viewData('reviewArticles')->contains('id', $article->id))->toBeTrue();
    expect($response->viewData('selectedNewsId'))->toBe($article->id);
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
    $xpath = new DOMXPath($document);
    $modal = $xpath->query('//*[@x-data[contains(., "modalName: \'news-review-'.$article->id.'\'")]]')->item(0);

    expect($modal)->not->toBeNull();
    expect($modal->getAttribute('x-data'))->toContain('show: true');
    $response->assertSee(route('admin.news.approve', $article), false);
});

test('selected news that is no longer awaiting review does not reopen moderation', function (): void {
    $admin = User::factory()->admin()->create();
    $article = NewsArticle::factory()->rejected()->create();

    $this->actingAs($admin, 'admin')->get(route('admin.news.index', ['selected' => $article->id]))->assertOk()
        ->assertDontSee('news-review-'.$article->id, false);
});
