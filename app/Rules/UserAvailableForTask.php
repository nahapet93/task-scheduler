<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\UserAvailability;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;

final class UserAvailableForTask implements DataAwareRule, ValidationRule
{
    /**
     * All of the data under validation.
     *
     * @var array<string, mixed>
     */
    private array $data = [];

    /**
     * Create a new rule instance.
     */
    public function __construct(
        private readonly ?int $excludeTaskId = null
    ) {}

    /**
     * Set the data under validation.
     *
     * @param  array<string, mixed>  $data
     */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $userId = $value;
        $startDate = $this->data['start_date'] ?? null;
        $endDate = $this->data['end_date'] ?? null;

        if (! $userId || ! $startDate || ! $endDate) {
            return;
        }

        // Check if user has overlapping tasks
        $query = UserAvailability::query()
            ->where('user_id', $userId)
            ->where(function (Builder $q) use ($startDate, $endDate): void {
                // Check for any overlap
                $q->whereBetween('start_date', [$startDate, $endDate])
                    ->orWhereBetween('end_date', [$startDate, $endDate])
                    ->orWhere(function (Builder $q) use ($startDate, $endDate): void {
                        $q->where('start_date', '<=', $startDate)
                            ->where('end_date', '>=', $endDate);
                    });
            });

        // Exclude current task when updating
        if ($this->excludeTaskId !== null && $this->excludeTaskId !== 0) {
            $query->where('task_id', '!=', $this->excludeTaskId);
        }

        if ($query->exists()) {
            $fail('The user is not available during the specified date range.');
        }
    }
}
