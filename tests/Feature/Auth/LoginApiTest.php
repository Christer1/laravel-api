<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

beforeEach(function () {
    // clear rate limiters for test email to ensure clean state
    $throttlekey = Str::transliterate(Str::lower('test@example.com') . '|' . '127.0.0.1');
    RateLimiter::clear($throttlekey);
});

test('user can login with valid credentials via api', function () {
    $user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => bcrypt('password123')
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'test@example.com',
        'password' => 'password123',
    ]);

    $response->assertStatus(200)
        ->assertJsonStructure([
            'user' => [
                'id',
                'name',
                'email',
            ],
            'token',
        ])->assertJson([
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
            ]);

    expect($response->json('token'))->not->toBeEmpty();
    $this->assertAuthenticated();
});

// user cannot login with invalid email via api
test('user cannot login with invalid email via api', function () {
    $user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => bcrypt('password123')
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'test2@example.com',
        'password' => 'password123',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('email');

    $this->assertGuest();
});

// user cannot login with invalid password via api
test('user cannot login with invalid password via api', function () {
    $user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => bcrypt('password123')
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'test@example.com',
        'password' => 'wrong-password',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('email');

    $this->assertGuest();
});

// login requires email field
test('login requires email field', function () {
    $user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => bcrypt('password123')
    ]);

    $response = $this->postJson('/api/login', [
        'email' => '',
        'password' => 'password123',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('email');
});

// login requires password field
test('login requires password field', function () {
    $user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => bcrypt('password123')
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'test@example.com',
        'password' => '',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('password');
});

// login requires valid email format
test('login requires valid email format', function () {
    $user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => bcrypt('password123')
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'test',
        'password' => 'password123',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('email');
});

// login rate limited after too many attempts
test('login rate limited after too many attempts', function () {
    $user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => bcrypt('password123')
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/login', [
            'email' => 'test@example.com',
            'password' => 'wrong-password',
        ]);
    }

    $response = $this->postJson('/api/login', [
        'email' => 'test@example.com',
        'password' => 'password123',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('email');
});

// login works after rate limit expires
test('login works after rate limit expires', function () {
    $user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => bcrypt('password123')
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/login', [
            'email' => 'test@example.com',
            'password' => 'wrong-password',
        ]);
    }

    // clear rate limiters for test email to ensure clean state
    $throttlekey = Str::transliterate(Str::lower('test@example.com') . '|' . '127.0.0.1');
    RateLimiter::clear($throttlekey);

    // now login should work
    $response = $this->postJson('/api/login', [
        'email' => 'test@example.com',
        'password' => 'password123',
    ]);

    $response->assertStatus(200)
        ->assertJsonStructure([
            'user' => [
                'id',
                'name',
                'email',
            ],
            'token',
        ]);
    $this->assertAuthenticated();
});

// login endpoint requires guest middleware
test('login endpoint requires guest middleware', function () {
    $user = User::factory()->create();

    // Authenticated user should not be able to access login endpoint
    $response = $this->actingAs($user, 'sanctum')->postJson('/api/login', [
        'email' => 'test@example.com',
        'password' => 'password123',
    ]);

    // this should redirect or return 302/401 depending on the middleware configuration
    $response->assertStatus(302);
});

// login response contains correct user data structure
test('login response contains correct user data structure', function () {
    $user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => bcrypt('password123')
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'test@example.com',
        'password' => 'password123',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ]);

    // verify password is not exposed in response
    $responseData = $response->json();
    expect($responseData['user'])->not->toHaveKey('password');
    expect($responseData['user'])->not->toHaveKey('remember_token');

    $this->assertAuthenticated();
});