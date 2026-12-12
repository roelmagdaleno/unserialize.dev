<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The columns whose values now live in `metadata`, each with the path it moves to.
     *
     * @var array<string, string>
     */
    private const array COLUMN_PATHS = [
        'input_size_bucket' => 'input.size',
        'input_traits' => 'input.traits',
        'result_type' => 'result_type',
        'request_url' => 'request.url',
        'referrer_url' => 'request.referrer',
        'user_agent' => 'request.user_agent',
        'http_status' => 'request.status',
        'api_version' => 'api.version',
        'mcp_tool' => 'mcp.tool',
        'mcp_transport' => 'mcp.transport',
        'mcp_protocol_version' => 'mcp.protocol_version',
    ];

    /**
     * Move every context column into one `metadata` JSON column.
     */
    public function up(): void
    {
        Schema::table('usage_events', function (Blueprint $table) {
            /**
             * Context that varies by interface and event, nested by group with
             * empty values left out. The shape is the one `UsageEventRecorder`
             * writes; it never holds the submitted value or the result.
             */
            $table->json('metadata')->nullable()->after('diagnostic');
        });

        DB::table('usage_events')->select(['id', ...array_keys(self::COLUMN_PATHS)])->chunkById(500, function (Collection $events): void {
            foreach ($events as $event) {
                DB::table('usage_events')->where('id', $event->id)->update([
                    'metadata' => $this->metadataFor($event),
                ]);
            }
        });

        Schema::table('usage_events', function (Blueprint $table) {
            $table->dropColumn(array_keys(self::COLUMN_PATHS));
        });
    }

    /**
     * Restore the context columns from `metadata` and drop it.
     */
    public function down(): void
    {
        Schema::table('usage_events', function (Blueprint $table) {
            $table->string('input_size_bucket', 20)->nullable()->after('duration_ms');
            $table->json('input_traits')->nullable()->after('diagnostic');
            $table->string('result_type', 20)->nullable()->after('input_traits');
            $table->string('api_version', 20)->nullable()->after('result_type');
            $table->unsignedSmallInteger('http_status')->nullable()->after('api_version');
            $table->string('mcp_tool', 80)->nullable()->after('http_status');
            $table->string('mcp_transport', 20)->nullable()->after('mcp_tool');
            $table->string('mcp_protocol_version', 20)->nullable()->after('mcp_transport');
            $table->text('user_agent')->nullable()->after('mcp_protocol_version');
            $table->text('referrer_url')->nullable()->after('user_agent');
            $table->text('request_url')->nullable()->after('referrer_url');
        });

        DB::table('usage_events')->select(['id', 'metadata'])->chunkById(500, function (Collection $events): void {
            foreach ($events as $event) {
                DB::table('usage_events')->where('id', $event->id)->update($this->columnsFor($event));
            }
        });

        Schema::table('usage_events', function (Blueprint $table) {
            $table->dropColumn('metadata');
        });
    }

    /**
     * Build the `metadata` JSON for one row from its context columns.
     */
    private function metadataFor(object $event): ?string
    {
        $metadata = [];

        foreach (self::COLUMN_PATHS as $column => $path) {
            $value = $column === 'input_traits' && $event->input_traits !== null
                ? json_decode($event->input_traits, true)
                : $event->{$column};

            if ($value === null || $value === []) {
                continue;
            }

            data_set($metadata, $path, $column === 'http_status' ? (int) $value : $value);
        }

        return $metadata === [] ? null : json_encode($metadata, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Read the context columns of one row back out of its `metadata` JSON.
     *
     * @return array<string, mixed>
     */
    private function columnsFor(object $event): array
    {
        $metadata = json_decode($event->metadata ?? 'null', true) ?? [];
        $columns = [];

        foreach (self::COLUMN_PATHS as $column => $path) {
            $columns[$column] = data_get($metadata, $path);
        }

        $columns['input_traits'] = $columns['input_traits'] === null ? null : json_encode($columns['input_traits']);

        return $columns;
    }
};
