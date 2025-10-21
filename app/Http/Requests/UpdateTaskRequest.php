<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Contracts\Validation\ValidationRule;
use App\Rules\UserAvailableForTask;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateTaskRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->is_admin;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $task = $this->route('task');
        $taskId = $task instanceof Task ? $task->id : (is_numeric($task) ? (int) $task : null);

        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['sometimes', 'date', 'after_or_equal:start_date'],
            'status' => ['sometimes', 'string', 'in:pending,in_progress,completed,on_hold'],
            'assigned_to' => ['sometimes', 'integer', 'exists:users,id', new UserAvailableForTask($taskId)],
        ];
    }

    /**
     * Get custom error messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.max' => 'The task title cannot exceed 255 characters.',
            'end_date.after_or_equal' => 'The end date must be on or after the start date.',
            'status.in' => 'The task status must be one of: pending, in_progress, completed, on_hold.',
            'assigned_to.exists' => 'The selected user does not exist.',
        ];
    }
}
