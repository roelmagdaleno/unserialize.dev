<?php

namespace App\Mcp\Methods;

use App\Data\UsageContext;
use App\Enums\ConversionInterface;
use App\Enums\UsageEventType;
use App\Mcp\Servers\UnserializeServer;
use App\Services\UsageEventRecorder;
use Laravel\Mcp\Server\Methods\Initialize;
use Laravel\Mcp\Server\ServerContext;
use Laravel\Mcp\Transport\JsonRpcRequest;
use Laravel\Mcp\Transport\JsonRpcResponse;

/**
 * Answers `initialize` and records the protocol version the server negotiated.
 *
 * - Only sessions that open with the `initialize` handshake are recorded.
 *   Clients on a discovery-handshake version call `server/discover` instead.
 * - Laravel MCP dispatches no event for `initialize`, so this handler replaces
 *   the package's own in {@see UnserializeServer::boot()}.
 * - Only the negotiated version is recorded. The client's name, version and
 *   capabilities are arbitrary caller-supplied values and are not read.
 */
class RecordingInitialize extends Initialize
{
    /**
     * Persists the usage event.
     */
    public function __construct(private readonly UsageEventRecorder $recorder) {}

    /**
     * Negotiate the protocol version, then record it as a usage event.
     */
    public function handle(JsonRpcRequest $request, ServerContext $context): JsonRpcResponse
    {
        $response = parent::handle($request, $context);
        $protocolVersion = $response->content['result']['protocolVersion'] ?? null;

        $this->recorder->record(
            ConversionInterface::Mcp,
            UsageEventType::McpSessionInitialized,
            new UsageContext(mcpProtocolVersion: $protocolVersion),
        );

        return $response;
    }
}
