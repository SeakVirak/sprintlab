<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_for_guests(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertSee('SprintLab')
            ->assertSee('Sign in');
    }

    public function test_user_can_login_with_valid_credentials_and_session_is_regenerated(): void
    {
        $user = User::factory()->pm()->create([
            'email' => 'manager@sprintlab.test',
            'password' => 'secret-pass',
        ]);

        $this->startSession();
        $oldSessionId = session()->getId();

        $response = $this->post(route('login.store'), [
            'email' => 'manager@sprintlab.test',
            'password' => 'secret-pass',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($oldSessionId, session()->getId());
    }

    public function test_user_cannot_login_with_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'dev@sprintlab.test',
            'password' => 'correct-password',
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'dev@sprintlab.test',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_validates_required_fields(): void
    {
        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'not-an-email',
            'password' => '',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        Event::fake([Lockout::class]);

        $user = User::factory()->create([
            'email' => 'limited@sprintlab.test',
            'password' => 'correct-password',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'correct-password',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        Event::assertDispatched(Lockout::class);
    }

    public function test_role_cannot_be_changed_via_login_input_or_mass_assignment(): void
    {
        $user = User::factory()->developer()->create([
            'email' => 'member@sprintlab.test',
            'password' => 'secret-pass',
        ]);

        $this->post(route('login.store'), [
            'email' => 'member@sprintlab.test',
            'password' => 'secret-pass',
            'role' => UserRole::Admin->value,
        ])->assertRedirect(route('dashboard'));

        $this->assertSame(UserRole::Developer, $user->fresh()->role);

        $user->fill(['role' => UserRole::Admin->value])->save();
        $this->assertSame(UserRole::Developer, $user->fresh()->role);
    }

    public function test_authenticated_user_is_redirected_away_from_login_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('login'));

        $response->assertRedirect(route('dashboard'));
    }

    public function test_guest_is_redirected_from_dashboard_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_sees_role_on_dashboard(): void
    {
        $user = User::factory()->productOwner()->create(['name' => 'Pat Owner']);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Pat Owner')
            ->assertSee('Product Owner');
    }

    public function test_logout_is_post_only(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/logout')
            ->assertStatus(405);

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_logout_and_session_is_invalidated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);
        $this->startSession();
        $oldSessionId = session()->getId();
        $oldToken = session()->token();

        $response = $this->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNotSame($oldSessionId, session()->getId());
        $this->assertNotSame($oldToken, session()->token());

        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_guest_posting_logout_redirects_to_login(): void
    {
        $this->post(route('logout'))->assertRedirect(route('login'));
    }

    public function test_database_seeder_creates_one_demo_user_per_role_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 5);

        foreach (UserRole::cases() as $role) {
            $this->assertDatabaseHas('users', [
                'role' => $role->value,
            ]);
        }

        $admin = User::query()->where('email', 'admin@sprintlab.test')->firstOrFail();
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue($admin->hasRole(UserRole::Admin));
        $this->assertFalse($admin->hasRole(UserRole::QA));
    }
}
