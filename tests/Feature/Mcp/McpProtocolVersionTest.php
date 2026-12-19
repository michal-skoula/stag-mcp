<?php

use App\Models\User;

/*
 * Stateless MCP (2026-07-28) is what lets claude.ai show approval forms in
 * the chat, so the endpoint has to offer it, and keep answering clients that
 * still open with an initialize handshake.
 */
function protocolToken(): string
{
    return User::factory()->create()->createToken('mcp')->plainTextToken;
}

it('offers protocol 2026-07-28 on server/discover', function () {
    postStatelessMcp(protocolToken(), 'server/discover')
        ->assertOk()
        ->assertJsonPath('result.supportedVersions', ['2026-07-28'])
        ->assertJsonStructure(['result' => ['capabilities', 'instructions']]);
});

it('lists the tools to a stateless client', function () {
    $names = collect(postStatelessMcp(protocolToken(), 'tools/list')->assertOk()->json('result.tools'))->pluck('name');

    expect($names)->toContain('list-rooms');
});

it('answers a legacy initialize with the version the client asked for', function () {
    $this->withToken(protocolToken())
        ->postJson(route('mcp.stag'), [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
            'params' => [
                'protocolVersion' => '2025-11-25',
                'capabilities' => [],
                'clientInfo' => ['name' => 'pest', 'version' => '1.0'],
            ],
        ])
        ->assertOk()
        ->assertJsonPath('result.protocolVersion', '2025-11-25');
});

it('rejects a stateless request without the Mcp-Method header', function () {
    $this->withToken(protocolToken())
        ->postJson(route('mcp.stag'), [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/list',
            'params' => ['_meta' => [
                'io.modelcontextprotocol/protocolVersion' => '2026-07-28',
                'io.modelcontextprotocol/clientCapabilities' => (object) [],
            ]],
        ], ['MCP-Protocol-Version' => '2026-07-28'])
        ->assertStatus(400)
        ->assertJsonPath('error.message', 'Header mismatch: The [Mcp-Method] header is required.');
});

it('rejects a stateless request for a protocol version the server does not speak', function () {
    $this->withToken(protocolToken())
        ->postJson(route('mcp.stag'), [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/list',
            'params' => ['_meta' => [
                'io.modelcontextprotocol/protocolVersion' => '2099-01-01',
                'io.modelcontextprotocol/clientCapabilities' => (object) [],
            ]],
        ], ['MCP-Protocol-Version' => '2099-01-01', 'Mcp-Method' => 'tools/list'])
        ->assertStatus(400)
        ->assertJsonPath('error.message', 'Unsupported protocol version');
});
