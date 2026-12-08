<?php

namespace App\Models;

use App\Utils\Enums\ExpenseCategory;
use App\Utils\Enums\ExpenseFrequency;
use Illuminate\Database\Eloquent\Model;

class RecurringExpense extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'amount',
        'category',
        'notes',
        'start_date',
        'frequency',
        'schedule_config',
        'is_active',
        'last_processed_at',
        'next_process_at',
    ];

    protected $casts = [
        'frequency' => ExpenseFrequency::class,
        'schedule_config' => 'array',
        'category' => ExpenseCategory::class,
        'start_date' => 'datetime',
        'last_processed_at' => 'datetime',
        'next_process_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function generatedExpenses()
    {
        return $this->hasMany(Expense::class, 'recurring_expense_id')->orderByDesc('created_at');
    }

    /**
     * The schedule as an array. Rows saved before the schedule_config fix hold
     * a JSON string inside the JSON column, so decode once more when needed.
     */
    public function schedule(): array
    {
        $config = $this->schedule_config;

        if (is_string($config)) {
            $config = json_decode($config, true);
        }

        return is_array($config) ? $config : [];
    }

    public function getExecutionDaysAttribute()
    {
        $config = $this->schedule();

        if (!$config) {
            return null;
        }

        return match ($this->frequency) {
            ExpenseFrequency::DAILY => isset($config['days']) && is_array($config['days'])
                ? implode(', ', $config['days'])
                : null,
            ExpenseFrequency::WEEKLY => isset($config['day_of_week'])
                ? ucfirst($config['day_of_week'])
                : null,
            ExpenseFrequency::MONTHLY => isset($config['day_of_month'])
                ? "Day {$config['day_of_month']} of every month"
                : null,
            default => null,
        };
    }
}
