<?php

use App\Enums\EventStatus;
use App\Enums\NewsStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReportStatus;
use App\Enums\VerificationStatus;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\NewsArticle;
use App\Models\OrganizerProfile;
use App\Models\Payment;
use App\Models\Report;
use App\Models\User;

test('eo verification table supports column sorting in both directions', function (): void {
    $admin = User::factory()->admin()->create();
    OrganizerProfile::factory()->create([
        'organization_name' => 'Zeta Event',
        'verification_status' => VerificationStatus::Pending,
    ]);
    OrganizerProfile::factory()->create([
        'organization_name' => 'Alpha Event',
        'verification_status' => VerificationStatus::Pending,
    ]);

    $ascResponse = $this->actingAs($admin, 'admin')
        ->get(route('admin.eo-verifications', ['sort' => 'organization_name', 'direction' => 'asc']))
        ->assertOk();

    expect($ascResponse->viewData('organizers')->pluck('organization_name')->all())
        ->toBe(['Alpha Event', 'Zeta Event']);

    $descResponse = $this->actingAs($admin, 'admin')
        ->get(route('admin.eo-verifications', ['sort' => 'organization_name', 'direction' => 'desc']))
        ->assertOk();

    expect($descResponse->viewData('organizers')->pluck('organization_name')->all())
        ->toBe(['Zeta Event', 'Alpha Event']);
});

test('active events table supports sorting by title', function (): void {
    $admin = User::factory()->admin()->create();
    $eo = OrganizerProfile::factory()->create(['verification_status' => VerificationStatus::Verified]);
    $category = EventCategory::factory()->create();

    Event::factory()->create([
        'organizer_id' => $eo->id,
        'category_id' => $category->id,
        'title' => 'Zumba Fest',
        'status' => EventStatus::Active,
    ]);
    Event::factory()->create([
        'organizer_id' => $eo->id,
        'category_id' => $category->id,
        'title' => 'Art Fair',
        'status' => EventStatus::Active,
    ]);

    $asc = $this->actingAs($admin, 'admin')
        ->get(route('admin.active-events.index', ['sort' => 'title', 'direction' => 'asc']))
        ->assertOk();

    expect($asc->viewData('events')->pluck('title')->all())
        ->toBe(['Art Fair', 'Zumba Fest']);
});

test('users table supports sorting by name', function (): void {
    $admin = User::factory()->admin()->create();
    User::factory()->create(['name' => 'Zaki Crew', 'role' => 'volunteer']);
    User::factory()->create(['name' => 'Andi Crew', 'role' => 'volunteer']);

    $asc = $this->actingAs($admin, 'admin')
        ->get(route('admin.users.index', ['sort' => 'name', 'direction' => 'asc']))
        ->assertOk();

    expect($asc->viewData('users')->pluck('name')->all())
        ->toBe(['Andi Crew', 'Zaki Crew']);
});

test('reports table supports sorting by reason', function (): void {
    $admin = User::factory()->admin()->create();
    $reporter = User::factory()->create(['role' => 'volunteer']);
    $reported = User::factory()->create(['role' => 'eo']);

    Report::factory()->create([
        'reporter_id' => $reporter->id,
        'reported_id' => $reported->id,
        'reason' => 'Zzz Pelanggaran',
        'status' => ReportStatus::Pending,
    ]);
    Report::factory()->create([
        'reporter_id' => $reporter->id,
        'reported_id' => $reported->id,
        'reason' => 'Aaa Penipuan',
        'status' => ReportStatus::Pending,
    ]);

    $asc = $this->actingAs($admin, 'admin')
        ->get(route('admin.reports.index', ['sort' => 'reason', 'direction' => 'asc']))
        ->assertOk();

    expect($asc->viewData('reports')->pluck('reason')->all())
        ->toBe(['Aaa Penipuan', 'Zzz Pelanggaran']);
});

test('transactions table supports sorting by amount', function (): void {
    $admin = User::factory()->admin()->create();
    $eo = OrganizerProfile::factory()->create(['verification_status' => VerificationStatus::Verified]);
    $event = Event::factory()->create(['organizer_id' => $eo->id, 'status' => EventStatus::Active]);

    Payment::factory()->create(['event_id' => $event->id, 'amount' => 500000, 'status' => PaymentStatus::Paid]);
    Payment::factory()->create(['event_id' => $event->id, 'amount' => 150000, 'status' => PaymentStatus::Paid]);

    $asc = $this->actingAs($admin, 'admin')
        ->get(route('admin.transactions.index', ['sort' => 'amount', 'direction' => 'asc']))
        ->assertOk();

    expect($asc->viewData('transactions')->pluck('amount')->map(fn ($v) => (int) $v)->all())
        ->toBe([150000, 500000]);
});

test('admin dashboard shows kelola berita entry and sidebar groups stay organized', function (): void {
    $admin = User::factory()->admin()->create();
    NewsArticle::factory()->create(['status' => NewsStatus::Approved]);

    $response = $this->actingAs($admin, 'admin')
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewHas('publishedNewsCount', 1)
        ->assertSee(route('admin.news.index'), false);

    $content = $response->getContent();
    expect($content)->toContain('Menu Utama', 'Kurasi &amp; Moderasi', 'Pengguna &amp; Keuangan');
});
