<?php

use App\Enums\SyntaxErrorCode;
use App\Http\Middleware\ValidateMcpRequestOrigin;
use App\Mcp\Servers\UnserializeServer;
use App\Mcp\Tools\ConvertSerializedDataTool;
use App\Models\Output;
use App\Services\Serialized;
use Illuminate\Http\Request;
use Laravel\Mcp\Facades\Mcp;

test('the mcp tool converts serialized input without persistence', function () {
    UnserializeServer::tool(ConvertSerializedDataTool::class, [
        'serialized' => 'a:2:{s:4:"name";s:5:"Codex";s:6:"active";b:1;}',
    ])->assertOk()->assertStructuredContent([
        'data' => [
            'value' => ['name' => 'Codex', 'active' => true],
            'format' => 'json',
        ],
        'meta' => ['retained' => false],
    ]);

    expect(Output::query()->count())->toBe(0);
    $this->assertDatabaseHas('conversion_metrics', [
        'interface' => 'mcp',
        'outcome' => 'success',
        'count' => 1,
    ]);
});

test('the mcp tool converts an object to a JSON object', function () {
    UnserializeServer::tool(ConvertSerializedDataTool::class, [
        'serialized' => 'O:4:"User":2:{s:4:"name";s:3:"Ada";s:5:"email";s:15:"ada@example.com";}',
    ])->assertOk()->assertStructuredContent([
        'data' => [
            'value' => ['name' => 'Ada', 'email' => 'ada@example.com'],
            'format' => 'json',
        ],
        'meta' => ['retained' => false],
    ]);
});

test('the mcp tool exposes stable conversion errors', function (string $serialized, string $code) {
    UnserializeServer::tool(ConvertSerializedDataTool::class, [
        'serialized' => $serialized,
    ])->assertHasErrors()->assertStructuredContent(fn ($json) => $json
        ->where('error.code', $code)
        ->has('error.message'));
})->with([
    'invalid input' => ['not serialized', 'invalid_input'],
    'custom-serialized object' => ['C:11:"ArrayObject":0:{}', 'unsupported_object'],
    'excessive input' => ['s:'.Serialized::MAX_INPUT_BYTES.':"'.str_repeat('x', Serialized::MAX_INPUT_BYTES).'";', 'input_too_large'],
]);

test('the mcp tool rejects missing, non-string, and unexpected arguments', function (array $arguments) {
    UnserializeServer::tool(ConvertSerializedDataTool::class, $arguments)
        ->assertHasErrors()
        ->assertStructuredContent(fn ($json) => $json
            ->where('error.code', 'validation_error')
            ->where('error.message', 'Provide exactly one string field named serialized.'));
})->with([
    'missing input' => [[]],
    'non-string input' => [['serialized' => 123]],
    'unexpected field' => [['serialized' => 'N;', 'extra' => true]],
]);

test('mcp discovery describes the single safe conversion tool', function () {
    $tool = app(ConvertSerializedDataTool::class)->toArray();

    expect($tool)
        ->toMatchArray([
            'name' => 'convert_php_serialized_data',
            'title' => 'Convert PHP Serialized Data',
            'annotations' => [
                'readOnlyHint' => true,
                'idempotentHint' => true,
                'destructiveHint' => false,
                'openWorldHint' => false,
                'title' => 'Convert PHP Serialized Data',
            ],
        ])
        ->and($tool['description'])->toContain('262144 bytes', 'objects convert to their properties', 'not retained')
        ->and($tool['inputSchema']['properties']['serialized']['maxLength'])->toBe(Serialized::MAX_INPUT_BYTES)
        ->and($tool['inputSchema']['required'])->toBe(['serialized'])
        ->and($tool['inputSchema']['additionalProperties'])->toBeFalse()
        ->and($tool)->toHaveKey('outputSchema.properties.data')
        ->and($tool)->toHaveKey('outputSchema.properties.error');
});

test('the anonymous mcp transport is separately rate limited', function () {
    $route = Mcp::getWebServer('mcp/unserialize');

    expect($route)->not->toBeNull()
        ->and($route->middleware())->toContain('throttle:unserialize-mcp');
});

test('the mcp transport rejects a forged host', function () {
    $response = app(ValidateMcpRequestOrigin::class)->handle(
        Request::create('http://attacker.example/mcp/unserialize', 'POST'),
        fn () => response('', 200),
    );

    expect($response->getStatusCode())->toBe(403)
        ->and($response->getContent())->toContain('Forbidden origin or host.');
});

test('the mcp transport rejects a cross-origin request', function () {
    $this->withHeader('Origin', 'https://attacker.example')->postJson('/mcp/unserialize', [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'initialize',
        'params' => [
            'protocolVersion' => '2025-11-25',
            'capabilities' => [],
            'clientInfo' => ['name' => 'test-client', 'version' => '1.0.0'],
        ],
    ])->assertForbidden()
        ->assertJsonPath('error.code', -32600)
        ->assertJsonPath('error.message', 'Forbidden: The request origin is not allowed.');
});

test('the mcp transport rejects a malformed origin with a path', function () {
    $this->withHeader('Origin', config('app.url').'/unexpected')->postJson('/mcp/unserialize', [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'initialize',
        'params' => [
            'protocolVersion' => '2025-11-25',
            'capabilities' => [],
            'clientInfo' => ['name' => 'test-client', 'version' => '1.0.0'],
        ],
    ])->assertForbidden()
        ->assertJsonPath('error.code', -32000);
});

test('the mcp transport accepts the configured origin', function () {
    $this->withHeader('Origin', config('app.url'))->postJson('/mcp/unserialize', [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'initialize',
        'params' => [
            'protocolVersion' => '2025-11-25',
            'capabilities' => [],
            'clientInfo' => ['name' => 'test-client', 'version' => '1.0.0'],
        ],
    ])->assertOk()
        ->assertJsonPath('result.serverInfo.name', 'Unserialize Server');
});

test('mcp requests other than tool calls are never rate limited', function () {
    foreach (range(1, 15) as $id) {
        $this->withHeader('Origin', config('app.url'))->postJson('/mcp/unserialize', [
            'jsonrpc' => '2.0',
            'id' => $id,
            'method' => 'tools/list',
        ])->assertOk();
    }
});

test('the mcp transport refuses the eleventh tool call within a minute', function () {
    $callTool = fn (int $id) => $this->withHeader('Origin', config('app.url'))->postJson('/mcp/unserialize', [
        'jsonrpc' => '2.0',
        'id' => $id,
        'method' => 'tools/call',
        'params' => [
            'name' => ConvertSerializedDataTool::NAME,
            'arguments' => ['serialized' => 'b:1;'],
        ],
    ]);

    foreach (range(1, 10) as $id) {
        $callTool($id)->assertOk();
    }

    $callTool(11)->assertTooManyRequests()
        ->assertJsonPath('error.code', 'rate_limited');
});

test('rate limiting is isolated from the application database', function () {
    expect(config('cache.limiter'))->toBe('array')
        ->and(file_get_contents(base_path('.env.example')))->toContain('CACHE_LIMITER=file');
});

test('the mcp tool returns a located diagnostic for invalid input', function () {
    UnserializeServer::tool(ConvertSerializedDataTool::class, [
        'serialized' => 'a:10:{s:4:"names";s:6:"Chrome";}',
    ])->assertHasErrors()->assertStructuredContent(fn ($json) => $json
        ->where('error.code', 'invalid_input')
        ->where('error.message', 'Invalid serialized data.')
        ->where('error.diagnostic.code', 'string_length_mismatch')
        ->where('error.diagnostic.offset', 6)
        ->where('error.diagnostic.length', 11)
        ->where('error.diagnostic.suggestion', 'Change `s:4:` to `s:5:`.')
        ->has('error.diagnostic.message'));
});

test('the mcp tool omits the diagnostic for failures without a byte position', function () {
    UnserializeServer::tool(ConvertSerializedDataTool::class, [
        'serialized' => 'C:11:"ArrayObject":0:{}',
    ])->assertHasErrors()->assertStructuredContent(fn ($json) => $json
        ->where('error.code', 'unsupported_object')
        ->has('error.message')
        ->missing('error.diagnostic'));
});

test('mcp discovery declares the diagnostic as an optional closed object', function () {
    $tool = app(ConvertSerializedDataTool::class)->toArray();
    $error = $tool['outputSchema']['properties']['error'];
    $diagnostic = $error['properties']['diagnostic'];

    expect($diagnostic['additionalProperties'])->toBeFalse()
        ->and($diagnostic['required'])->toEqualCanonicalizing(['code', 'message', 'offset', 'length'])
        ->and($diagnostic['properties']['code']['enum'])->toEqualCanonicalizing(array_map(
            static fn (SyntaxErrorCode $code): string => $code->value,
            SyntaxErrorCode::cases(),
        ))
        ->and($error['required'] ?? [])->not->toContain('diagnostic')
        ->and($tool['description'])->toContain('never rewrites the input for you');
});
