<?php

namespace Database\Factories;

use App\Enums\ConversionInterface;
use App\Enums\ConversionOutcome;
use App\Enums\UsageEventType;
use App\Models\UsageEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UsageEvent>
 */
class UsageEventFactory extends Factory
{
    protected $model = UsageEvent::class;

    /**
     * Every generated value stays inside the bounded vocabulary the column
     * allows, so a factory row can never widen what the table is allowed to
     * hold beyond what the application itself writes.
     */
    public function definition(): array
    {
        return [
            'occurred_at' => now()->utc(),
            'interface' => ConversionInterface::Browser,
            'event' => UsageEventType::ConversionCompleted,
            'outcome' => ConversionOutcome::Success->value,
            'diagnostic' => null,
            'duration_ms' => fake()->randomFloat(3, 0, 500),
            'metadata' => [
                'input' => ['size' => fake()->randomElement(['0-1KiB', '1-16KiB', '16-64KiB'])],
                'result_type' => 'array',
                'request' => [
                    'url' => 'https://unserialize.test/convert',
                    'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)',
                    'status' => 200,
                    'content_type' => 'text/plain',
                ],
            ],
        ];
    }

    /**
     * Place the event at a fixed moment, for retention-boundary coverage.
     */
    public function occurredAt(string $occurredAt): static
    {
        return $this->state(['occurred_at' => $occurredAt]);
    }
}
