<?php

namespace App\Services;

use App\Data\UsageContext;
use App\Enums\ConversionInterface;
use App\Enums\ConversionOutcome;
use App\Enums\InputTrait;
use App\Enums\SyntaxErrorCode;
use App\Enums\UsageEventType;
use App\Models\UsageEvent;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Persists one immutable usage event, best effort.
 *
 * Every column and every `metadata` key is assigned by name below. There is no
 * mass assignment and no caller-supplied array, so the set of things this
 * application can store is the set written here and nothing a future caller adds.
 */
readonly class UsageEventRecorder
{
    /**
     * Sanitizes the untrusted values before they are stored.
     */
    public function __construct(private UsageMetadataNormalizer $normalizer) {}

    /**
     * Record one event.
     *
     * A write failure is swallowed: the interaction the caller is reporting has
     * already happened, so telemetry must not turn it into an error. The warning
     * carries the exception class and not its message, because a query exception
     * repeats the statement it failed on, and that statement holds the very
     * values this table is careful about.
     *
     * @param  list<InputTrait>  $inputTraits
     */
    public function record(
        ConversionInterface $interface,
        UsageEventType $event,
        ?UsageContext $context = null,
        ?ConversionOutcome $outcome = null,
        ?float $durationMs = null,
        ?string $inputSizeBucket = null,
        ?SyntaxErrorCode $diagnostic = null,
        array $inputTraits = [],
    ): void {
        try {
            $usageEvent = new UsageEvent;

            $usageEvent->occurred_at = CarbonImmutable::now('UTC');
            $usageEvent->interface = $interface;
            $usageEvent->event = $event;
            $usageEvent->outcome = $outcome?->value;
            $usageEvent->diagnostic = $diagnostic?->value;
            $usageEvent->duration_ms = $durationMs;
            $usageEvent->metadata = $this->buildMetadata($context, $inputSizeBucket, $inputTraits);

            $usageEvent->save();
        } catch (Throwable $exception) {
            Log::warning('usage.event_write_failed', [
                'interface' => $interface->value,
                'event' => $event->value,
                'outcome' => $outcome?->value,
                'exception' => $exception::class,
            ]);
        }
    }

    /**
     * Build the event's `metadata`, nested by group, without empty values.
     *
     * @param  list<InputTrait>  $inputTraits
     * @return array{
     *     input?: array{size?: string, traits?: list<string>},
     *     result_type?: string,
     *     request?: array{
     *         url?: string, referrer?: string, user_agent?: string, status?: int,
     *         content_type?: string, origin?: string,
     *         fetch?: array{site?: string, mode?: string, dest?: string},
     *     },
     *     api?: array{version?: string},
     *     mcp?: array{tool?: string, transport?: string, protocol_version?: string},
     * }|null
     */
    private function buildMetadata(?UsageContext $context, ?string $inputSizeBucket, array $inputTraits): ?array
    {
        $metadata = $this->withoutEmptyValues([
            'input' => [
                'size' => $inputSizeBucket,
                'traits' => array_map(static fn (InputTrait $trait): string => $trait->value, $inputTraits),
            ],
            'result_type' => $context?->resultType,
            'request' => [
                'url' => $this->normalizer->url($context?->requestUrl),
                'referrer' => $this->normalizer->url($context?->referrerUrl),
                'user_agent' => $this->normalizer->userAgent($context?->userAgent),
                'status' => $context?->httpStatus,
                'content_type' => $this->normalizer->contentType($context?->contentType),
                'origin' => $this->normalizer->origin($context?->origin),
                'fetch' => [
                    'site' => $this->normalizer->fetchSite($context?->fetchSite),
                    'mode' => $this->normalizer->fetchMode($context?->fetchMode),
                    'dest' => $this->normalizer->fetchDest($context?->fetchDest),
                ],
            ],
            'api' => ['version' => $context?->apiVersion],
            'mcp' => [
                'tool' => $context?->mcpTool,
                'transport' => $context?->mcpTransport,
                'protocol_version' => $this->normalizer->protocolVersion($context?->mcpProtocolVersion),
            ],
        ]);

        return $metadata === [] ? null : $metadata;
    }

    /**
     * Drop every null value and every group left empty, at any depth.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function withoutEmptyValues(array $values): array
    {
        $kept = [];

        foreach ($values as $key => $value) {
            $value = is_array($value) && ! array_is_list($value) ? $this->withoutEmptyValues($value) : $value;

            if ($value === null || $value === []) {
                continue;
            }

            $kept[$key] = $value;
        }

        return $kept;
    }
}
