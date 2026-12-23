<?php

namespace App\Events;

/**
 * One read of the shared STAG reference cache: "hit" (fresh entry), "miss"
 * (fetched from STAG) or "stale" (STAG failed and the old copy was served).
 */
final readonly class ReferenceDataRead
{
    public function __construct(public string $dataset, public string $outcome) {}
}
