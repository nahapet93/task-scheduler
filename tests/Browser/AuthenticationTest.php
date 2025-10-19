<?php

declare(strict_types=1);

use App\Models\User;

beforeEach(function (): void {
    $this->artisan('migrate:fresh --seed');
});

it('displays the login page', function (): void {
    $page = visit('/login');

    $page->assertSee('Login')
        ->assertSee('Email')
        ->assertSee('Password')
        ->assertNoJavascriptErrors();
});

it('can login with valid credentials', function (): void {
    $user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => bcrypt('Pa$w0rd'),
    ]);

    $page = visit('/login');

    $page->fill('email', 'test@example.com')
        ->fill('password', 'Pa$w0rd')
        ->click('Login')
        ->waitForNavigation()
        ->assertSee('Task Scheduler')
        ->assertNoJavascriptErrors();
});

it('displays validation errors for invalid login', function (): void {
    $page = visit('/login');

    $page->fill('email', 'invalid@example.com')
        ->fill('password', 'wrongpassword')
        ->click('Login')
        ->pause(1000)
        ->assertSee('Invalid credentials')
        ->assertNoJavascriptErrors();
});

it('can navigate to registration page', function (): void {
    $page = visit('/login');

    $page->click('Register')
        ->waitForNavigation()
        ->assertSee('Create Account')
        ->assertSee('Name')
        ->assertNoJavascriptErrors();
});

it('can register a new user', function (): void {
    $page = visit('/register');

    $page->fill('name', 'Test User')
        ->fill('email', 'newuser@example.com')
        ->fill('password', 'Pa$w0rd')
        ->fill('password_confirmation', 'Pa$w0rd')
        ->click('Register')
        ->waitForNavigation()
        ->assertSee('Task Scheduler')
        ->assertNoJavascriptErrors();

    expect(User::query()->where('email', 'newuser@example.com')->exists())->toBeTrue();
});

it('can logout', function (): void {
    $user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => bcrypt('Pa$w0rd'),
    ]);

    $page = visit('/login');

    $page->fill('email', 'test@example.com')
        ->fill('password', 'Pa$w0rd')
        ->click('Login')
        ->waitForNavigation()
        ->assertSee($user->name)
        ->click('mdi-logout')
        ->waitForNavigation()
        ->assertSee('Login')
        ->assertNoJavascriptErrors();
});

it('redirects authenticated users from login page to tasks', function (): void {
    $user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => bcrypt('Pa$w0rd'),
    ]);

    $page = visit('/login');

    $page->fill('email', 'test@example.com')
        ->fill('password', 'Pa$w0rd')
        ->click('Login')
        ->waitForNavigation();

    $page2 = visit('/login');
    $page2->waitForNavigation()
        ->assertPath('/tasks')
        ->assertNoJavascriptErrors();
});
