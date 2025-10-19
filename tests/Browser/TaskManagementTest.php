<?php

declare(strict_types=1);

use App\Models\Task;
use App\Models\User;

beforeEach(function (): void {
    $this->artisan('migrate:fresh --seed');
});

it('displays tasks list for authenticated user', function (): void {
    $user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => bcrypt('Pa$w0rd'),
    ]);

    $page = visit('/login');

    $page->fill('email', 'test@example.com')
        ->fill('password', 'Pa$w0rd')
        ->click('Login')
        ->waitForNavigation()
        ->assertSee('Tasks')
        ->assertNoJavascriptErrors();
});

it('can filter tasks by status', function (): void {
    $admin = User::query()->where('is_admin', true)->first();

    $page = visit('/login');

    $page->fill('email', $admin->email)
        ->fill('password', 'Pa$w0rd')
        ->click('Login')
        ->waitForNavigation()
        ->select('status', 'pending')
        ->pause(1000)
        ->assertNoJavascriptErrors();
});

it('can search tasks by title', function (): void {
    $admin = User::query()->where('is_admin', true)->first();

    Task::factory()->create([
        'title' => 'Unique Test Task',
        'assigned_to' => $admin->id,
        'created_by' => $admin->id,
        'start_date' => now()->format('Y-m-d'),
        'end_date' => now()->addDays(5)->format('Y-m-d'),
    ]);

    $page = visit('/login');

    $page->fill('email', $admin->email)
        ->fill('password', 'Pa$w0rd')
        ->click('Login')
        ->waitForNavigation()
        ->fill('search', 'Unique Test Task')
        ->pause(1000)
        ->assertSee('Unique Test Task')
        ->assertNoJavascriptErrors();
});

it('admin can open create task dialog', function (): void {
    $admin = User::query()->where('is_admin', true)->first();

    $page = visit('/login');

    $page->fill('email', $admin->email)
        ->fill('password', 'Pa$w0rd')
        ->click('Login')
        ->waitForNavigation()
        ->click('Create Task')
        ->pause(500)
        ->assertSee('Create Task')
        ->assertSee('Title')
        ->assertSee('Description')
        ->assertSee('Start Date')
        ->assertSee('End Date')
        ->assertNoJavascriptErrors();
});

it('admin can create a new task', function (): void {
    $admin = User::query()->where('is_admin', true)->first();
    $user = User::query()->where('is_admin', false)->first();

    $page = visit('/login');

    $page->fill('email', $admin->email)
        ->fill('password', 'Pa$w0rd')
        ->click('Login')
        ->waitForNavigation()
        ->click('Create Task')
        ->pause(500)
        ->fill('title', 'Browser Test Task')
        ->fill('description', 'This task was created via browser test')
        ->fill('start_date', now()->addDays(10)->format('Y-m-d'))
        ->fill('end_date', now()->addDays(15)->format('Y-m-d'))
        ->select('status', 'pending')
        ->select('assigned_to', (string) $user->id)
        ->click('Create')
        ->pause(1000)
        ->assertSee('Browser Test Task')
        ->assertNoJavascriptErrors();

    expect(Task::query()->where('title', 'Browser Test Task')->exists())->toBeTrue();
});

it('non-admin users cannot see create task button', function (): void {
    $user = User::query()->where('is_admin', false)->first();

    $page = visit('/login');

    $page->fill('email', $user->email)
        ->fill('password', 'Pa$w0rd')
        ->click('Login')
        ->waitForNavigation()
        ->assertDontSee('Create Task')
        ->assertNoJavascriptErrors();
});

it('displays task details correctly', function (): void {
    $admin = User::query()->where('is_admin', true)->first();

    $task = Task::factory()->create([
        'title' => 'Test Task Details',
        'description' => 'Test description for browser test',
        'assigned_to' => $admin->id,
        'created_by' => $admin->id,
        'start_date' => now()->format('Y-m-d'),
        'end_date' => now()->addDays(5)->format('Y-m-d'),
        'status' => 'in_progress',
    ]);

    $page = visit('/login');

    $page->fill('email', $admin->email)
        ->fill('password', 'Pa$w0rd')
        ->click('Login')
        ->waitForNavigation()
        ->assertSee('Test Task Details')
        ->assertSee('Test description for browser test')
        ->assertNoJavascriptErrors();
});

it('admin can edit a task', function (): void {
    $admin = User::query()->where('is_admin', true)->first();

    $task = Task::factory()->create([
        'title' => 'Original Title',
        'assigned_to' => $admin->id,
        'created_by' => $admin->id,
        'start_date' => now()->addDays(20)->format('Y-m-d'),
        'end_date' => now()->addDays(25)->format('Y-m-d'),
    ]);

    $page = visit('/login');

    $page->fill('email', $admin->email)
        ->fill('password', 'Pa$w0rd')
        ->click('Login')
        ->waitForNavigation()
        ->assertSee('Original Title')
        ->click('Edit')
        ->pause(500)
        ->assertSee('Edit Task')
        ->fill('title', 'Updated Title')
        ->click('Update')
        ->pause(1000)
        ->assertSee('Updated Title')
        ->assertNoJavascriptErrors();

    expect(Task::query()->where('title', 'Updated Title')->exists())->toBeTrue();
});

it('admin can delete a task', function (): void {
    $admin = User::query()->where('is_admin', true)->first();

    $task = Task::factory()->create([
        'title' => 'Task to Delete',
        'assigned_to' => $admin->id,
        'created_by' => $admin->id,
        'start_date' => now()->addDays(30)->format('Y-m-d'),
        'end_date' => now()->addDays(35)->format('Y-m-d'),
    ]);

    $page = visit('/login');

    $page->fill('email', $admin->email)
        ->fill('password', 'Pa$w0rd')
        ->click('Login')
        ->waitForNavigation()
        ->assertSee('Task to Delete')
        ->click('Delete')
        ->pause(500)
        ->assertDontSee('Task to Delete')
        ->assertNoJavascriptErrors();

    expect(Task::query()->where('id', $task->id)->exists())->toBeFalse();
});
