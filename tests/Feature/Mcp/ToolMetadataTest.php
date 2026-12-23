<?php

use App\Mcp\Servers\StagMcpServer;
use Laravel\Mcp\Server\Tool;

/*
 * Every client rejects a tool whose name breaks this pattern, and some reject
 * the whole server with it. The directories additionally require a title and
 * an explicit read-only or destructive hint on every tool.
 */
function registeredTools(): array
{
    $tools = (new ReflectionClass(StagMcpServer::class))->getDefaultProperties()['tools'];

    return array_map(fn (string $class): array => [$class, app($class)], $tools);
}

it('gives every tool a short, valid name and a short title', function () {
    foreach (registeredTools() as [$class, $tool]) {
        expect($tool->name())->toMatch('/^[a-z][a-z0-9-]{0,63}$/', $class)
            ->and(mb_strlen($tool->title()))->toBeLessThanOrEqual(40, "{$class} has a long title");
    }
});

it('annotates every tool with read-only, open-world and, for writes, destructive hints', function () {
    foreach (registeredTools() as [$class, $tool]) {
        /** @var Tool $tool */
        $annotations = $tool->annotations();

        expect($annotations)->toHaveKeys(['readOnlyHint', 'openWorldHint'], "{$class} is missing a hint");

        if ($annotations['readOnlyHint'] === false) {
            expect($annotations)->toHaveKey('destructiveHint', message: "{$class} writes but does not say whether it is destructive");
        }
    }
});

it('registers each tool class under a unique name', function () {
    $names = array_map(fn (array $pair) => $pair[1]->name(), registeredTools());

    expect($names)->toBe(array_values(array_unique($names)));
});
