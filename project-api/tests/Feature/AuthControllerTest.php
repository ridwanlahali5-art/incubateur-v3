<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_a_visitor_and_returns_a_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Alice',
            'email' => 'alice@example.com',
            'password' => 'secret123',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('user.email', 'alice@example.com')
            ->assertJsonStructure(['user' => ['id', 'name', 'email'], 'token']);

        $this->assertDatabaseHas('users', [
            'email' => 'alice@example.com',
            'role' => 'visitor',
        ]);
        $this->assertTrue(Hash::check('secret123', User::firstWhere('email', 'alice@example.com')->password));
    }

    public function test_register_rejects_a_duplicate_email(): void
    {
        User::factory()->create(['email' => 'alice@example.com']);

        $this->postJson('/api/register', [
            'name' => 'Alice',
            'email' => 'alice@example.com',
            'password' => 'secret123',
        ])->assertStatus(422)->assertJsonValidationErrors('email');
    }

    public function test_register_rejects_a_too_short_password(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Alice',
            'email' => 'alice@example.com',
            'password' => '123',
        ])->assertStatus(422)->assertJsonValidationErrors('password');
    }

    public function test_login_returns_a_token_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'alice@example.com',
            'password' => Hash::make('secret123'),
        ]);

        $this->postJson('/api/login', [
            'email' => 'alice@example.com',
            'password' => 'secret123',
        ])->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonStructure(['token']);
    }

    public function test_login_fails_with_an_invalid_password(): void
    {
        User::factory()->create([
            'email' => 'alice@example.com',
            'password' => Hash::make('secret123'),
        ]);

        $this->postJson('/api/login', [
            'email' => 'alice@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(422)->assertJsonValidationErrors('email');
    }

    public function test_login_fails_for_an_unknown_email(): void
    {
        $this->postJson('/api/login', [
            'email' => 'nobody@example.com',
            'password' => 'secret123',
        ])->assertStatus(422)->assertJsonValidationErrors('email');
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);
        $token = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ])->json('token');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Déconnecté avec succès.');

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_user_endpoint_returns_the_authenticated_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('id', $user->id);
    }

    public function test_user_endpoint_requires_authentication(): void
    {
        $this->getJson('/api/user')->assertStatus(401);
    }

    public function test_become_creator_promotes_a_visitor(): void
    {
        $user = User::factory()->visitor()->create();

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/user/become-creator')
            ->assertOk()
            ->assertJsonPath('user.role', 'creator');

        $this->assertSame('creator', $user->fresh()->role);
    }

    public function test_become_creator_rejects_an_existing_creator(): void
    {
        $user = User::factory()->creator()->create();

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/user/become-creator')
            ->assertStatus(422)
            ->assertJsonPath('message', 'Vous êtes déjà porteur de projet.');
    }

    public function test_update_profile_changes_name_and_email(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/user/profile', [
                'name' => 'Nouveau nom',
                'email' => 'nouveau@example.com',
            ])->assertOk()
            ->assertJsonPath('user.name', 'Nouveau nom');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'nouveau@example.com',
        ]);
    }

    public function test_update_profile_hashes_a_new_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/user/profile', [
                'password' => 'nouveau-mot-de-passe',
                'password_confirmation' => 'nouveau-mot-de-passe',
            ])->assertOk();

        $this->assertTrue(Hash::check('nouveau-mot-de-passe', $user->fresh()->password));
    }

    public function test_update_profile_rejects_an_unconfirmed_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/user/profile', ['password' => 'nouveau-mot-de-passe'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_update_profile_allows_keeping_the_same_email(): void
    {
        $user = User::factory()->create(['email' => 'alice@example.com']);

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/user/profile', ['email' => 'alice@example.com'])
            ->assertOk();
    }

    public function test_delete_account_removes_the_user_and_its_tokens(): void
    {
        $user = User::factory()->create();
        $user->createToken('api-token');

        $this->actingAs($user, 'sanctum')
            ->deleteJson('/api/user/account')
            ->assertOk()
            ->assertJsonPath('message', 'Compte supprimé avec succès.');

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'tokenable_type' => User::class,
        ]);
    }
}
