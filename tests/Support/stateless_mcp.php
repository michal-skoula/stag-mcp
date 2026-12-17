<?php

use Illuminate\Testing\TestResponse;

/*
 * Posts a stateless MCP request (protocol 2026-07-28) to the STAG endpoint.
 * Every request carries the protocol version and client capabilities in
 * `_meta`, and mirrors the method and name in the Mcp-* headers.
 */
function postStatelessMcp(string $token, string $method, array $params = [], int $id = 1): TestResponse
{
    $params['_meta'] = [
        'io.modelcontextprotocol/protocolVersion' => '2026-07-28',
        'io.modelcontextprotocol/clientCapabilities' => (object) [],
        'io.modelcontextprotocol/clientInfo' => ['name' => 'pest', 'version' => '1.0'],
    ];

    $headers = [
        'MCP-Protocol-Version' => '2026-07-28',
        'Mcp-Method' => $method,
    ];

    if (in_array($method, ['tools/call', 'prompts/get'], true)) {
        $headers['Mcp-Name'] = $params['name'];
    }

    return test()->withToken($token)->postJson(route('mcp.stag'), [
        'jsonrpc' => '2.0',
        'id' => $id,
        'method' => $method,
        'params' => $params,
    ], $headers);
}
