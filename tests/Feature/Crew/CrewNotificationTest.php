<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Event;
use App\Models\EventPosition;
use App\Models\OrganizerProfile;
use App\Models\User;
use App\Models\VolunteerProfile;
use App\Notifications\ApplicationDecided;

test('crew dapat mengambil daftar notifikasi, menandai dibaca satuan, menandai semua dibaca, dan terisolasi antar akun', function () {
    $crew = User::factory()->volunteer()->create();
    $profile = VolunteerProfile::factory()->create(['user_id' => $crew->id]);
    $otherCrew = User::factory()->volunteer()->create();
    VolunteerProfile::factory()->create(['user_id' => $otherCrew->id]);

    $organizer = OrganizerProfile::factory()->verified()->create();
    $event = Event::factory()->active()->create([
        'organizer_id' => $organizer->id,
        'title' => 'Konser Kemerdekaan',
    ]);
    $pos1 = EventPosition::factory()->create(['event_id' => $event->id, 'name' => 'Runner']);
    $pos2 = EventPosition::factory()->create(['event_id' => $event->id, 'name' => 'Ticketing']);

    $app1 = Application::factory()->create([
        'volunteer_profile_id' => $profile->id,
        'position_id' => $pos1->id,
        'status' => ApplicationStatus::Accepted,
    ]);
    $app2 = Application::factory()->rejected()->create([
        'volunteer_profile_id' => $profile->id,
        'position_id' => $pos2->id,
    ]);

    $crew->notify(new ApplicationDecided($app1, 'accepted'));
    $crew->notify(new ApplicationDecided($app2, 'rejected'));

    $listResponse = $this->actingAs($crew, 'crew')
        ->getJson(route('api.notifications.index'));

    $listResponse->assertOk()->assertJsonCount(2);
    $firstId = $listResponse->json('0.id');

    $this->actingAs($otherCrew, 'crew')
        ->postJson(route('api.notifications.read', ['id' => $firstId]))
        ->assertNotFound();

    $this->actingAs($crew, 'crew')
        ->postJson(route('api.notifications.read', ['id' => $firstId]))
        ->assertOk()
        ->assertJson(['success' => true]);

    expect($crew->unreadNotifications()->count())->toBe(1);

    $this->actingAs($crew, 'crew')
        ->postJson(route('api.notifications.read-all'))
        ->assertOk()
        ->assertJson(['success' => true]);

    expect($crew->unreadNotifications()->count())->toBe(0);
});
