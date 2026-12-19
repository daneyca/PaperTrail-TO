<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SensitiveWriteRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_submission_is_limited_and_returns_http_429(): void
    {
        $payload = [
            'role' => User::ROLE_HEAD_OFFICE,
            'user_id' => 'RATE-LIMIT-LOGIN-TEST',
            'password' => 'NotThePassword123!',
            'security_code' => 'invalid',
        ];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), $payload)->assertRedirect();
        }

        $this->post(route('login.store'), $payload)
            ->assertStatus(429)
            ->assertHeader('Retry-After');
    }

    public function test_password_recovery_submission_is_limited(): void
    {
        $payload = [
            'user_id' => 'RATE-LIMIT-RECOVERY-TEST',
            'email' => 'rate-limit@example.test',
            'security_code' => 'invalid',
        ];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('password.email'), $payload)->assertRedirect();
        }

        $this->post(route('password.email'), $payload)
            ->assertStatus(429)
            ->assertHeader('Retry-After');
    }

    public function test_supplier_signing_submission_route_uses_its_dedicated_throttle(): void
    {
        $route = Route::getRoutes()->getByName('supplier-signing.submit');

        $this->assertNotNull($route);
        $this->assertContains('throttle:supplier-signing', $route->middleware());
    }

    public function test_supplier_signing_limiter_allows_ten_requests_then_returns_http_429(): void
    {
        Route::middleware('throttle:supplier-signing')
            ->post('/_tests/supplier-signing/{token}', static fn () => response()->noContent())
            ->name('tests.supplier-signing');

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->post('/_tests/supplier-signing/TEST-SUPPLIER-TOKEN')->assertNoContent();
        }

        $this->post('/_tests/supplier-signing/TEST-SUPPLIER-TOKEN')
            ->assertStatus(429)
            ->assertHeader('Retry-After');
    }

    public function test_authenticated_write_limit_allows_normal_requests_then_returns_429(): void
    {
        Route::middleware('throttle.writes')
            ->post('/_tests/sensitive-write', static fn () => response()->noContent())
            ->name('tests.sensitive-write');

        $user = User::factory()->create([
            'user_id' => 'RATE-LIMIT-WRITER',
            'role' => User::ROLE_HEAD_OFFICE,
            'status' => User::STATUS_ACTIVE,
            'must_change_password' => false,
        ]);

        $this->actingAs($user);

        for ($attempt = 0; $attempt < 60; $attempt++) {
            $this->post('/_tests/sensitive-write')->assertNoContent();
        }

        $this->post('/_tests/sensitive-write')
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertSeeText('Too many requests');
    }
}
