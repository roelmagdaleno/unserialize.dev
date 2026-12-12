<x-layouts.app>
    <article class="mt-10 max-w-4xl space-y-6 leading-7 text-zinc-700 dark:text-zinc-300">
        <h1 class="text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white">API and MCP developer guide</h1>
        <p class="text-zinc-500 dark:text-zinc-400">Last updated December 12, 2026.</p>
        <p>Unserialize exposes the same stateless conversion behavior through one read-only MCP tool and a versioned JSON API. Both interfaces convert serialized objects to JSON objects of their properties, reject custom-serialized objects and enums, accept at most 262,144 input bytes, and retain neither submitted data nor converted output.</p>

        <x-page-contents :sections="[
            'mcp' => 'Model Context Protocol',
            'connect-client' => 'Connect your MCP client',
            'http-api' => 'HTTP API',
            'limits' => 'Limits',
            'errors' => 'Error codes',
            'privacy-security' => 'Privacy and safe use',
        ]" />

        <section class="scroll-mt-6 space-y-3" id="mcp" aria-labelledby="mcp-heading">
            <h2 id="mcp-heading" class="text-xl font-semibold text-zinc-950 dark:text-white">Model Context Protocol</h2>
            <p>Connect a Streamable HTTP MCP client to <code>{{ url('/mcp/unserialize') }}</code>. The public endpoint requires no credentials and is separately limited to {{ config('conversion.rate_limit.per_minute') }} requests per minute per network address.</p>
            <p>Discover and call <code>convert_php_serialized_data</code> with one string argument named <code>serialized</code>. The tool is declared read-only, idempotent, non-destructive, and closed-world. It returns the same <code>data</code> and <code>meta</code> structure as the <a class="text-blue-900 underline dark:text-blue-300" href="#http-api">HTTP API</a>, or a stable structured <code>error</code> carrying the same <code>error.diagnostic</code> object. The tool never rewrites the submitted value for you.</p>
            <pre class="overflow-x-auto rounded-lg p-4" data-lang="json">{
  "name": "convert_php_serialized_data",
  "arguments": {"serialized": "b:0;"}
}</pre>
        </section>

        <section class="scroll-mt-6 space-y-3" id="connect-client" aria-labelledby="connect-client-heading">
            <h2 id="connect-client-heading" class="text-xl font-semibold text-zinc-950 dark:text-white">Connect your MCP client</h2>
            <p>Add the server once and your agent can convert serialized values on its own.</p>

            <h3 class="font-semibold text-zinc-950 dark:text-white">Claude Code</h3>
            <pre class="overflow-x-auto rounded-lg p-4" data-lang="bash">claude mcp add --transport http unserialize {{ url('/mcp/unserialize') }}</pre>

            <h3 class="font-semibold text-zinc-950 dark:text-white">Claude Desktop and claude.ai</h3>
            <p>Open <strong>Settings</strong>, then <strong>Connectors</strong>, choose <strong>Add custom connector</strong>, and paste <code>{{ url('/mcp/unserialize') }}</code> as the URL.</p>

            <h3 class="font-semibold text-zinc-950 dark:text-white">Cursor</h3>
            <p>Add the server to <code>~/.cursor/mcp.json</code>, or to <code>.cursor/mcp.json</code> in a project:</p>
            <pre class="overflow-x-auto rounded-lg p-4" data-lang="json">{
  "mcpServers": {
    "unserialize": {"url": "{{ url('/mcp/unserialize') }}"}
  }
}</pre>

            <h3 class="font-semibold text-zinc-950 dark:text-white">VS Code</h3>
            <p>Add the server to <code>.vscode/mcp.json</code> in your workspace:</p>
            <pre class="overflow-x-auto rounded-lg p-4" data-lang="json">{
  "servers": {
    "unserialize": {"type": "http", "url": "{{ url('/mcp/unserialize') }}"}
  }
}</pre>
        </section>

        <section class="scroll-mt-6 space-y-3" id="http-api" aria-labelledby="http-api-heading">
            <h2 id="http-api-heading" class="text-xl font-semibold text-zinc-950 dark:text-white">HTTP API</h2>
            <p>Send JSON to <code>POST {{ url('/api/v1/unserialize') }}</code> with <code>Content-Type: application/json</code>. Anonymous clients may make {{ config('conversion.rate_limit.per_minute') }} requests per minute per network address.</p>
            <pre class="overflow-x-auto rounded-lg p-4" data-lang="bash">curl --request POST '{{ url('/api/v1/unserialize') }}' \
  --header 'Content-Type: application/json' \
  --data '{"serialized":"a:2:{s:4:\"name\";s:5:\"Codex\";s:6:\"active\";b:1;}"}'</pre>
            <pre class="overflow-x-auto rounded-lg p-4" data-lang="json">{
  "data": {
    "value": {"name": "Codex", "active": true},
    "format": "json"
  },
  "meta": {"retained": false}
}</pre>
            <p>When a value cannot be decoded, the <code>invalid_input</code> response adds an <code>error.diagnostic</code> object locating the first problem by byte offset, with a suggested correction where one can be proven. The key is omitted when the failure has no byte position, such as an enum. Diagnostics never contain bytes from the submitted value&mdash;use <code>offset</code> and <code>length</code> to index the input you already hold.</p>

            <pre class="overflow-x-auto rounded-lg p-4" data-lang="json">{
  "error": {
    "code": "invalid_input",
    "message": "Invalid serialized data.",
    "diagnostic": {
      "code": "string_length_mismatch",
      "message": "The string starting at byte 6 declares 4 bytes but 5 bytes precede the closing quote.",
      "offset": 6,
      "length": 11,
      "suggestion": "Change `s:4:` to `s:5:`."
    }
  }
}</pre>

            <p>Validation failures use the separate <code>error.details</code> key for a field-to-messages map, so the two never share a shape. The machine-readable <a class="text-blue-900 underline dark:text-blue-300" href="{{ route('openapi') }}">OpenAPI 3.1 description</a> documents request, success, validation, decoding-diagnostic, unsupported-object, encoding, size, media-type, and rate-limit responses.</p>
        </section>

        <section class="scroll-mt-6 space-y-3" id="limits" aria-labelledby="limits-heading">
            <h2 id="limits-heading" class="text-xl font-semibold text-zinc-950 dark:text-white">Limits</h2>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <caption class="sr-only">Limits that apply to the API and the MCP tool</caption>
                    <thead class="max-sm:sr-only">
                        <tr class="border-b border-zinc-300 dark:border-zinc-700">
                            <th scope="col" class="p-3">Limit</th>
                            <th scope="col" class="p-3">Value</th>
                            <th scope="col" class="p-3">API error</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        <tr class="max-sm:grid max-sm:py-2"><td class="p-3 max-sm:py-1 max-sm:font-semibold">Input size</td><td class="p-3 max-sm:py-1">{{ number_format(\App\Services\Serialized::MAX_INPUT_BYTES) }} bytes</td><td class="p-3 max-sm:py-1"><code>input_too_large</code></td></tr>
                        <tr class="max-sm:grid max-sm:py-2"><td class="p-3 max-sm:py-1 max-sm:font-semibold">Nesting depth</td><td class="p-3 max-sm:py-1">{{ \App\Services\Serialized::MAX_DEPTH }} levels</td><td class="p-3 max-sm:py-1"><code>depth_limit_exceeded</code></td></tr>
                        <tr class="max-sm:grid max-sm:py-2"><td class="p-3 max-sm:py-1 max-sm:font-semibold">Requests</td><td class="p-3 max-sm:py-1">{{ config('conversion.rate_limit.per_minute') }} per minute per network address, counted separately for the API and MCP</td><td class="p-3 max-sm:py-1"><code>rate_limited</code></td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="scroll-mt-6 space-y-3" id="errors" aria-labelledby="errors-heading">
            <h2 id="errors-heading" class="text-xl font-semibold text-zinc-950 dark:text-white">Error codes</h2>
            <p>Every error carries a stable <code>error.code</code>. Branch on the code, not on the message, which may be reworded.</p>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <caption class="sr-only">Error codes and their HTTP status in the API</caption>
                    <thead class="max-sm:sr-only">
                        <tr class="border-b border-zinc-300 dark:border-zinc-700">
                            <th scope="col" class="p-3">Code</th>
                            <th scope="col" class="p-3">HTTP</th>
                            <th scope="col" class="p-3">Meaning</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        <tr class="max-sm:grid max-sm:grid-cols-[minmax(0,1fr)_auto] max-sm:py-2"><td class="p-3 max-sm:py-1"><code>invalid_input</code></td><td class="p-3 max-sm:py-1">422</td><td class="p-3 max-sm:col-span-2 max-sm:py-1">The value cannot be decoded. <code>error.diagnostic</code> locates the first problem.</td></tr>
                        <tr class="max-sm:grid max-sm:grid-cols-[minmax(0,1fr)_auto] max-sm:py-2"><td class="p-3 max-sm:py-1"><code>unsupported_object</code></td><td class="p-3 max-sm:py-1">422</td><td class="p-3 max-sm:col-span-2 max-sm:py-1">The value holds a custom-serialized object or an enum.</td></tr>
                        <tr class="max-sm:grid max-sm:grid-cols-[minmax(0,1fr)_auto] max-sm:py-2"><td class="p-3 max-sm:py-1"><code>depth_limit_exceeded</code></td><td class="p-3 max-sm:py-1">422</td><td class="p-3 max-sm:col-span-2 max-sm:py-1">The value nests too deeply to convert.</td></tr>
                        <tr class="max-sm:grid max-sm:grid-cols-[minmax(0,1fr)_auto] max-sm:py-2"><td class="p-3 max-sm:py-1"><code>encoding_failed</code></td><td class="p-3 max-sm:py-1">422</td><td class="p-3 max-sm:col-span-2 max-sm:py-1">The decoded value cannot be represented as JSON.</td></tr>
                        <tr class="max-sm:grid max-sm:grid-cols-[minmax(0,1fr)_auto] max-sm:py-2"><td class="p-3 max-sm:py-1"><code>validation_error</code></td><td class="p-3 max-sm:py-1">422</td><td class="p-3 max-sm:col-span-2 max-sm:py-1">The request body is invalid. <code>error.details</code> lists the messages for each field.</td></tr>
                        <tr class="max-sm:grid max-sm:grid-cols-[minmax(0,1fr)_auto] max-sm:py-2"><td class="p-3 max-sm:py-1"><code>input_too_large</code></td><td class="p-3 max-sm:py-1">413</td><td class="p-3 max-sm:col-span-2 max-sm:py-1">The value is larger than {{ number_format(\App\Services\Serialized::MAX_INPUT_BYTES) }} bytes.</td></tr>
                        <tr class="max-sm:grid max-sm:grid-cols-[minmax(0,1fr)_auto] max-sm:py-2"><td class="p-3 max-sm:py-1"><code>unsupported_media_type</code></td><td class="p-3 max-sm:py-1">415</td><td class="p-3 max-sm:col-span-2 max-sm:py-1">The request is not JSON.</td></tr>
                        <tr class="max-sm:grid max-sm:grid-cols-[minmax(0,1fr)_auto] max-sm:py-2"><td class="p-3 max-sm:py-1"><code>rate_limited</code></td><td class="p-3 max-sm:py-1">429</td><td class="p-3 max-sm:col-span-2 max-sm:py-1">The client sent too many requests. Wait a minute and try again.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="scroll-mt-6 space-y-3" id="privacy-security" aria-labelledby="privacy-security-heading">
            <h2 id="privacy-security-heading" class="text-xl font-semibold text-zinc-950 dark:text-white">Privacy and safe use</h2>
            <p>Requests are processed in memory. Operational telemetry records only interface, outcome, a diagnostic category, latency, and an input-size bucket—not request bodies, converted values, byte offsets, or public output URLs. Redact secrets before sending data and review the <a class="text-blue-900 underline dark:text-blue-300" href="{{ route('privacy') }}">privacy contract</a> and <a class="text-blue-900 underline dark:text-blue-300" href="{{ route('home') }}#security">security guidance</a>.</p>
        </section>

        <x-converter-cta />
    </article>
</x-layouts.app>
