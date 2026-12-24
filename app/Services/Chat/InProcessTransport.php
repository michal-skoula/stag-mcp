<?php

namespace App\Services\Chat;

use Closure;
use Illuminate\Http\Response;
use Laravel\Mcp\Server\Contracts\Transport;
use LogicException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Collects what an MCP server sends, so the website chat can talk to it
 * without a network round trip.
 */
final class InProcessTransport implements Transport
{
    /** @var list<string> */
    public array $messages = [];

    public function onReceive(Closure $handler): void {}

    public function send(string $message): void
    {
        $this->messages[] = $message;
    }

    public function run(): Response|StreamedResponse
    {
        throw new LogicException('The in-process transport is driven by its caller.');
    }

    public function stream(Closure $stream): void
    {
        $stream();
    }
}
