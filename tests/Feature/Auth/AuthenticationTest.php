<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $attributes = []): User
    {
        return User::factory()->create($attributes + ['role' => User::ROLE_OWNER, 'is_active' => true, 'pin' => '123456']);
    }

    public function test_login_screen_lists_active_names_only(): void
    {
        $this->user(['name' => 'Amirul']);
        $this->user(['name' => 'Bekas Staff', 'is_active' => false]);

        $this->get('/login')->assertOk()->assertSee('Amirul')->assertDontSee('Bekas Staff')->assertDontSee('name="email"', false);
    }

    public function test_user_logs_in_with_their_pin(): void
    {
        $user = $this->user();

        $this->get(route('login.pin', $user))->assertOk()->assertSee('Hai, '.$user->name);
        $this->post(route('login.pin', $user), ['pin' => '123456'])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_pin_only_opens_its_own_account(): void
    {
        $user = $this->user();
        $other = $this->user(['pin' => '654321']);

        $this->post(route('login.pin', $other), ['pin' => '123456'])->assertSessionHasErrors('pin');

        $this->assertGuest();
    }

    public function test_five_wrong_pins_lock_the_account_out(): void
    {
        $user = $this->user();

        foreach (range(1, 5) as $attempt) {
            $this->post(route('login.pin', $user), ['pin' => '000000']);
        }

        $this->post(route('login.pin', $user), ['pin' => '123456'])->assertSessionHasErrors('pin');
        $this->assertGuest();
    }

    public function test_inactive_account_cannot_log_in(): void
    {
        $user = $this->user(['is_active' => false]);

        $this->post(route('login.pin', $user), ['pin' => '123456'])->assertNotFound();
        $this->assertGuest();
    }

    public function test_account_without_a_pin_sets_one_with_its_password(): void
    {
        $user = $this->user(['pin' => null]);

        $this->get(route('login.pin', $user))->assertRedirect(route('login.pin.edit', $user));
        $this->post(route('login.pin.update', $user), ['password' => 'wrong', 'pin' => '246810', 'pin_confirmation' => '246810'])->assertSessionHasErrors('password');
        $this->assertNull($user->refresh()->pin);

        $this->post(route('login.pin.update', $user), ['password' => 'password', 'pin' => '246810', 'pin_confirmation' => '246810'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');
        $this->post(route('login.pin', $user), ['pin' => '246810'])->assertRedirect(route('dashboard'));
    }

    public function test_owner_account_can_be_hidden_from_login_but_not_your_own(): void
    {
        $me = $this->user();
        $other = $this->user(['name' => 'Din']);

        $this->actingAs($me)->patch(route('staff.toggle', $other))->assertSessionHasNoErrors();
        $this->assertFalse($other->refresh()->is_active);
        $this->patch(route('staff.toggle', $me))->assertStatus(422);
        $this->assertTrue($me->refresh()->is_active);
    }

    public function test_users_can_logout(): void
    {
        $response = $this->actingAs($this->user())->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
