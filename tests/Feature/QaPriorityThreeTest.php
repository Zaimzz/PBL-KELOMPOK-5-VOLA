<?php

use App\Enums\EventStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\OrganizerProfile;
use App\Models\Payment;
use App\Models\User;

test('admin dashboard transaction count matches monthly paid revenue period', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $organizer = OrganizerProfile::factory()->verified()->create();
    $event = Event::factory()->create([
        'organizer_id' => $organizer->id,
        'status' => EventStatus::Active,
    ]);

    // 2 paid payments this month (Rp 170.000)
    Payment::factory()->count(2)->create([
        'event_id' => $event->id,
        'status' => PaymentStatus::Paid,
        'amount' => 85000,
        'created_at' => now(),
        'paid_at' => now(),
    ]);

    // 1 pending payment this month (must not be counted)
    Payment::factory()->create([
        'event_id' => $event->id,
        'status' => PaymentStatus::Pending,
        'amount' => 85000,
        'created_at' => now(),
    ]);

    // 3 paid payments last month (must not be counted in this month's metrics)
    Payment::factory()->count(3)->create([
        'event_id' => $event->id,
        'status' => PaymentStatus::Paid,
        'amount' => 85000,
        'created_at' => now()->subMonth(),
        'paid_at' => now()->subMonth(),
    ]);

    $this->actingAs($admin, 'admin')
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewHas('monthlyRevenue', 170000)
        ->assertViewHas('transactionCount', 2)
        ->assertSee('2 pembayaran lunas');
});

test('admin active events defaults to active status only while still allowing explicit status filters', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $organizer = OrganizerProfile::factory()->verified()->create();

    Event::factory()->create([
        'organizer_id' => $organizer->id,
        'title' => 'Event Aktif Utama',
        'status' => EventStatus::Active,
    ]);
    Event::factory()->create([
        'organizer_id' => $organizer->id,
        'title' => 'Event Sudah Ditutup',
        'status' => EventStatus::Closed,
    ]);
    Event::factory()->create([
        'organizer_id' => $organizer->id,
        'title' => 'Event Sudah Selesai',
        'status' => EventStatus::Finished,
    ]);

    // Default without status filter: only Active events (matches dashboard count)
    $this->actingAs($admin, 'admin')
        ->get(route('admin.active-events.index'))
        ->assertOk()
        ->assertSee('Event Aktif Utama')
        ->assertDontSee('Event Sudah Ditutup')
        ->assertDontSee('Event Sudah Selesai');

    // Explicit status=all: shows all published statuses
    $this->actingAs($admin, 'admin')
        ->get(route('admin.active-events.index', ['status' => 'all']))
        ->assertOk()
        ->assertSee('Event Aktif Utama')
        ->assertSee('Event Sudah Ditutup')
        ->assertSee('Event Sudah Selesai');

    // Explicit status=ditutup: shows Closed event
    $this->actingAs($admin, 'admin')
        ->get(route('admin.active-events.index', ['status' => 'ditutup']))
        ->assertOk()
        ->assertSee('Event Sudah Ditutup')
        ->assertDontSee('Event Aktif Utama');
});
