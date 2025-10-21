<?php

declare(strict_types=1);

use App\Jobs\UpdateUserAvailability;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('can list tasks', function (): void {
    $user = User::factory()->admin()->create();
    Task::factory()->count(5)->create();

    $response = $this->actingAs($user, 'sanctum')
        ->getJson('/api/tasks');

    $response->assertSuccessful()
        ->assertJsonStructure([
            'data' => [
                '*' => ['id', 'title', 'description', 'start_date', 'end_date', 'status', 'assigned_to'],
            ],
        ]);
});

it('non-admin user sees only assigned tasks', function (): void {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();
    $admin = User::factory()->admin()->create();

    // Create tasks assigned to different users
    Task::factory()->count(3)->create(['assigned_to' => $user1->id]);
    Task::factory()->count(2)->create(['assigned_to' => $user2->id]);

    // User1 should see only their 3 tasks
    $response = $this->actingAs($user1, 'sanctum')
        ->getJson('/api/tasks');

    $response->assertSuccessful()
        ->assertJsonCount(3, 'data');

    // Admin should see all 5 tasks
    $response = $this->actingAs($admin, 'sanctum')
        ->getJson('/api/tasks');

    $response->assertSuccessful()
        ->assertJsonCount(5, 'data');
});

it('admin can create a task', function (): void {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $response = $this->actingAs($admin, 'sanctum')
        ->postJson('/api/tasks', [
            'title' => 'New Task',
            'description' => 'Task description',
            'start_date' => now()->addDays(1)->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'status' => 'pending',
            'assigned_to' => $user->id,
        ]);

    $response->assertCreated()
        ->assertJsonStructure([
            'task' => ['id', 'title', 'start_date', 'end_date'],
            'message',
        ]);

    expect(Task::where('title', 'New Task')->exists())->toBeTrue();
});

it('non-admin cannot create a task', function (): void {
    $user = User::factory()->create();
    $assignedUser = User::factory()->create();

    $response = $this->actingAs($user, 'sanctum')
        ->postJson('/api/tasks', [
            'title' => 'New Task',
            'start_date' => now()->addDays(1)->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'status' => 'pending',
            'assigned_to' => $assignedUser->id,
        ]);

    $response->assertForbidden();
});

it('cannot assign task to user with overlapping dates', function (): void {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    // Create first task and manually create availability
    $task = Task::factory()->create([
        'assigned_to' => $user->id,
        'start_date' => now()->addDays(1),
        'end_date' => now()->addDays(5),
        'created_by' => $admin->id,
    ]);

    // Manually run the job to create availability
    UpdateUserAvailability::dispatchSync($task);

    // Try to create overlapping task
    $response = $this->actingAs($admin, 'sanctum')
        ->postJson('/api/tasks', [
            'title' => 'Overlapping Task',
            'start_date' => now()->addDays(3)->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
            'status' => 'pending',
            'assigned_to' => $user->id,
        ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors('assigned_to');
});

it('can update task status', function (): void {
    $admin = User::factory()->admin()->create();
    $task = Task::factory()->create(['created_by' => $admin->id]);

    $response = $this->actingAs($admin, 'sanctum')
        ->putJson("/api/tasks/{$task->id}", [
            'status' => 'completed',
        ]);

    $response->assertSuccessful();
    expect($task->fresh()->status)->toBe('completed');
});

it('admin can delete task', function (): void {
    $admin = User::factory()->admin()->create();
    $task = Task::factory()->create(['created_by' => $admin->id]);

    $response = $this->actingAs($admin, 'sanctum')
        ->deleteJson("/api/tasks/{$task->id}");

    $response->assertSuccessful();
    expect(Task::find($task->id))->toBeNull();
});
