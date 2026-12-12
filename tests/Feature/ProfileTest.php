<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_edit_page_is_displayed(): void
    {
        $user = User::factory()->volunteer()->create();

        $this->actingAs($user)
            ->get(route('crew.profile.edit'))
            ->assertOk();
    }

    public function test_account_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk();
    }

    public function test_eo_account_profile_page_is_displayed(): void
    {
        $eoUser = User::factory()->eo()->create();

        $this->actingAs($eoUser)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Keamanan &amp; Akun', false)
            ->assertSee('Panduan Keamanan Akun')
            ->assertSee(route('eo.organization'), false);
    }

    public function test_profile_information_can_be_updated(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/account/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('verification.notice', ['account' => $user->id]));

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentToTimes($user, VerifyEmail::class, 1);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/account/profile', [
                'name' => $user->name,
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/account/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/account/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/account/profile')
            ->delete('/account/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/account/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_eo_account_page_uses_eo_guard_when_crew_and_admin_are_also_logged_in(): void
    {
        $crew = User::factory()->volunteer()->create(['name' => 'Crew Tab', 'email' => 'crew-tab@example.com']);
        $admin = User::factory()->create(['role' => UserRole::Admin, 'name' => 'Admin Tab', 'email' => 'admin-tab@example.com']);
        $eoUser = User::factory()->eo()->create(['name' => 'EO Tab', 'email' => 'eo-tab@example.com']);
        $eoUser->organizerProfile()->create(['organization_name' => 'EO Org Multi']);

        $this->actingAs($crew, 'crew')
            ->actingAs($admin, 'admin')
            ->actingAs($eoUser, 'eo')
            ->get(route('eo.profile.edit'))
            ->assertOk()
            ->assertSee('Keamanan &amp; Akun', false)
            ->assertSee($eoUser->email)
            ->assertDontSee($crew->email)
            ->assertSee(route('eo.profile.update'), false)
            ->assertSee(route('eo.password.update'), false)
            ->assertSee(route('eo.profile.destroy'), false);

        $this->actingAs($crew, 'crew')
            ->actingAs($admin, 'admin')
            ->actingAs($eoUser, 'eo')
            ->patch(route('eo.profile.update'), [
                'name' => 'EO Updated Name',
                'email' => $eoUser->email,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('eo.profile.edit'));

        $this->assertSame('EO Updated Name', $eoUser->fresh()->name);
        $this->assertSame('Crew Tab', $crew->fresh()->name);

        $crewPasswordHash = $crew->fresh()->password;

        $this->actingAs($crew, 'crew')
            ->actingAs($admin, 'admin')
            ->actingAs($eoUser, 'eo')
            ->from(route('eo.profile.edit'))
            ->put(route('eo.password.update'), [
                'current_password' => 'password',
                'password' => 'new-eo-password-123',
                'password_confirmation' => 'new-eo-password-123',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('eo.profile.edit'));

        $this->assertTrue(Hash::check('new-eo-password-123', $eoUser->fresh()->password));
        $this->assertSame($crewPasswordHash, $crew->fresh()->password);

        $this->actingAs($crew, 'crew')
            ->actingAs($admin, 'admin')
            ->actingAs($eoUser, 'eo')
            ->delete(route('eo.profile.destroy'), [
                'password' => 'new-eo-password-123',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertNull($eoUser->fresh());
        $this->assertGuest('eo');
        $this->assertAuthenticatedAs($crew, 'crew');
        $this->assertAuthenticatedAs($admin, 'admin');
    }
}
