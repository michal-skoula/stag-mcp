<?php

use App\Models\User;

it('cuts off a client that calls the MCP server too often', function () {
    config(['services.stag.requests_per_minute' => 2]);
    $token = User::factory()->create()->createToken('test')->plainTextToken;

    $call = fn () => postStatelessMcp($token, 'tools/list');

    $call()->assertOk();
    $call()->assertOk();
    $call()->assertTooManyRequests();
});
