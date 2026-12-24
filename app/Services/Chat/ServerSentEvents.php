<?php

namespace App\Services\Chat;

use Generator;
use Psr\Http\Message\StreamInterface;

/**
 * Reads the `data:` payloads out of a server-sent event stream. Comment lines
 * (OpenRouter sends ": OPENROUTER PROCESSING" while a model wakes up), event
 * names and the closing "[DONE]" are skipped.
 */
final class ServerSentEvents
{
    /**
     * @return Generator<int, array<string, mixed>>
     */
    public static function read(StreamInterface $body): Generator
    {
        $buffer = '';

        while (! $body->eof()) {
            $buffer .= $body->read(1024);

            while (($end = strpos($buffer, "\n")) !== false) {
                $line = rtrim(substr($buffer, 0, $end), "\r");
                $buffer = substr($buffer, $end + 1);

                if ($data = self::decode($line)) {
                    yield $data;
                }
            }
        }

        if ($data = self::decode(rtrim($buffer, "\r"))) {
            yield $data;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function decode(string $line): ?array
    {
        if (! str_starts_with($line, 'data:')) {
            return null;
        }

        $data = json_decode(trim(substr($line, 5)), true);

        return is_array($data) ? $data : null;
    }
}
