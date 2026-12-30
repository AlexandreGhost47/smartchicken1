<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_sanctum_login_returns_a_token_and_me_returns_the_user(): void
    {
        $user = User::factory()->create([
            'login_user' => 'auth-client',
            'password' => Hash::make('password123'),
        ]);

        $login = $this->postJson('/api/auth/login', [
            'identifiant' => 'auth-client',
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonPath('type', 'Bearer')
            ->assertJsonPath('user.id', $user->id);

        $token = $login->json('token');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_sanctum_logout_revokes_the_current_token(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_expired_sanctum_token_is_rejected_with_401(): void
    {
        config(['sanctum.expiration' => 1]);
        $user = User::factory()->create();
        $token = $user->createToken('short-lived')->plainTextToken;

        $this->travel(2)->minutes();

        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_login_rejects_invalid_credentials_with_401(): void
    {
        User::factory()->create(['login_user' => 'auth-client']);

        $this->postJson('/api/auth/login', [
            'login_user' => 'auth-client',
            'password' => 'incorrect123',
        ])->assertUnauthorized();
    }

    public function test_login_is_limited_to_five_attempts_per_minute(): void
    {
        User::factory()->create(['login_user' => 'auth-client']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/auth/login', [
                'login_user' => 'auth-client',
                'password' => 'incorrect123',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/auth/login', [
            'login_user' => 'auth-client',
            'password' => 'incorrect123',
        ])->assertTooManyRequests();
    }

    public function test_suspended_account_cannot_login_or_use_an_existing_token(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
            'statut_user' => 'inactif',
        ]);

        $this->postJson('/api/auth/login', [
            'login_user' => $user->login_user,
            'password' => 'password123',
        ])->assertForbidden();

        $token = $user->createToken('existing')->plainTextToken;
        $this->withToken($token)->getJson('/api/auth/me')->assertForbidden();
    }

    public function test_jwt_login_can_access_protected_routes_and_logout_invalidates_token(): void
    {
        $user = User::factory()->create([
            'login_user' => 'jwt-client',
            'password' => Hash::make('password123'),
        ]);

        $login = $this->postJson('/api/jwt/login', [
            'identifiant' => 'jwt-client',
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonPath('type', 'Bearer')
            ->assertJsonPath('user.id', $user->id);

        $token = $login->json('token');

        $this->withToken($token)
            ->getJson('/api/jwt/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        $this->withToken($token)->getJson('/api/blocs')->assertOk();

        $this->withToken($token)->postJson('/api/jwt/logout')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/jwt/me')->assertUnauthorized();
    }

    public function test_jwt_refresh_returns_a_replacement_token(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);
        $token = $this->expireToken(auth('api')->login($user));
        app('tymon.jwt')->unsetToken();
        $this->app['auth']->forgetGuards();
        $expiredResponse = $this->withToken($token)->getJson('/api/jwt/me');
        $this->assertSame(401, $expiredResponse->status(), $expiredResponse->getContent());
        $this->app['auth']->forgetGuards();

        $response = $this->withToken($token)
            ->postJson('/api/jwt/refresh')
            ->assertOk()
            ->assertJsonPath('type', 'Bearer');

        $this->app['auth']->forgetGuards();
        $this->withToken($response->json('token'))
            ->getJson('/api/jwt/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_registration_assigns_only_the_client_role_and_hides_the_password(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'nom_user' => 'Client inscrit',
            'email' => 'inscription@example.com',
            'login_user' => 'inscription',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated()
            ->assertJsonMissingPath('user.data.password');

        $user = User::where('login_user', 'inscription')->firstOrFail();
        $this->assertSame(['client'], $user->roleLabels());
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertNotNull($response->json('token'));
    }

    private function expireToken(string $token): string
    {
        [$header, $payload] = explode('.', $token);
        $claims = json_decode(base64_decode(strtr($payload, '-_', '+/')), true, flags: JSON_THROW_ON_ERROR);
        $claims['exp'] = time() - 60;
        $encodedPayload = $this->base64UrlEncode(json_encode($claims, JSON_THROW_ON_ERROR));
        $unsignedToken = $header.'.'.$encodedPayload;
        $signature = hash_hmac('sha256', $unsignedToken, config('jwt.secret'), true);

        return $unsignedToken.'.'.$this->base64UrlEncode($signature);
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
