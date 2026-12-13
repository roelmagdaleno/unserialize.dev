# API and MCP developer guide

> Unserialize exposes the same stateless conversion behavior through one read-only MCP tool and a versioned JSON API. Both interfaces convert serialized objects to JSON objects of their properties, reject custom-serialized objects and enums, accept at most 262,144 input bytes, and retain neither submitted data nor converted output.

Last updated December 12, 2026.

## Model Context Protocol

Connect a Streamable HTTP MCP client to `{{ url('/mcp/unserialize') }}`. The public endpoint requires no credentials and is separately limited to {{ config('conversion.rate_limit.per_minute') }} requests per minute per network address.

Discover and call `convert_php_serialized_data` with one string argument named `serialized`. The tool is declared read-only, idempotent, non-destructive, and closed-world. It returns the same `data` and `meta` structure as the HTTP API, or a stable structured `error` carrying the same `error.diagnostic` object. The tool never rewrites the submitted value for you.

```json
{
  "name": "convert_php_serialized_data",
  "arguments": {"serialized": "b:0;"}
}
```

## Connect your MCP client

Add the server once and your agent can convert serialized values on its own.

### Claude Code

```bash
claude mcp add --transport http unserialize {{ url('/mcp/unserialize') }}
```

### Claude Desktop and claude.ai

Open **Settings**, then **Connectors**, choose **Add custom connector**, and paste `{{ url('/mcp/unserialize') }}` as the URL.

### Cursor

Add the server to `~/.cursor/mcp.json`, or to `.cursor/mcp.json` in a project:

```json
{
  "mcpServers": {
    "unserialize": {"url": "{{ url('/mcp/unserialize') }}"}
  }
}
```

### VS Code

Add the server to `.vscode/mcp.json` in your workspace:

```json
{
  "servers": {
    "unserialize": {"type": "http", "url": "{{ url('/mcp/unserialize') }}"}
  }
}
```

## HTTP API

Send JSON to `POST {{ url('/api/v1/unserialize') }}` with `Content-Type: application/json`. Anonymous clients may make {{ config('conversion.rate_limit.per_minute') }} requests per minute per network address.

```bash
curl --request POST '{{ url('/api/v1/unserialize') }}' \
  --header 'Content-Type: application/json' \
  --data '{"serialized":"a:2:{s:4:\"name\";s:5:\"Codex\";s:6:\"active\";b:1;}"}'
```

```json
{
  "data": {
    "value": {"name": "Codex", "active": true},
    "format": "json"
  },
  "meta": {"retained": false}
}
```

When a value cannot be decoded, the `invalid_input` response adds an `error.diagnostic` object locating the first problem by byte offset, with a suggested correction where one can be proven. The key is omitted when the failure has no byte position, such as an enum. Diagnostics never contain bytes from the submitted value—use `offset` and `length` to index the input you already hold.

```json
{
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
}
```

Validation failures use the separate `error.details` key for a field-to-messages map, so the two never share a shape. The machine-readable [OpenAPI 3.1 description]({{ route('openapi') }}) documents request, success, validation, decoding-diagnostic, unsupported-object, encoding, size, media-type, and rate-limit responses.

## Limits

| Limit | Value | API error |
| --- | --- | --- |
| Input size | {{ number_format(\App\Services\Serialized::MAX_INPUT_BYTES) }} bytes | `input_too_large` |
| Nesting depth | {{ \App\Services\Serialized::MAX_DEPTH }} levels | `depth_limit_exceeded` |
| Requests | {{ config('conversion.rate_limit.per_minute') }} per minute per network address, counted separately for the API and MCP | `rate_limited` |

## Error codes

Every error carries a stable `error.code`. Branch on the code, not on the message, which may be reworded.

| Code | HTTP | Meaning |
| --- | --- | --- |
| `invalid_input` | 422 | The value cannot be decoded. `error.diagnostic` locates the first problem. |
| `unsupported_object` | 422 | The value holds a custom-serialized object or an enum. |
| `depth_limit_exceeded` | 422 | The value nests too deeply to convert. |
| `encoding_failed` | 422 | The decoded value cannot be represented as JSON. |
| `validation_error` | 422 | The request body is invalid. `error.details` lists the messages for each field. |
| `input_too_large` | 413 | The value is larger than {{ number_format(\App\Services\Serialized::MAX_INPUT_BYTES) }} bytes. |
| `unsupported_media_type` | 415 | The request is not JSON. |
| `rate_limited` | 429 | The client sent too many requests. Wait a minute and try again. |

## Privacy and safe use

Requests are processed in memory. Operational telemetry records only interface, outcome, a diagnostic category, latency, and an input-size bucket—not request bodies, converted values, byte offsets, or public output URLs. Redact secrets before sending data and review the [privacy contract]({{ route('privacy') }}) and [security guidance]({{ route('home') }}#security).

## Try it in the converter

Paste a serialized value into the [converter]({{ route('home') }}) and read it as clean JSON. Nothing you paste is stored.
