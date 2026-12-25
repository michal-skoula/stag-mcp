<?php

namespace App\Listeners;

use App\Events\ReferenceDataRead;
use App\Models\CacheLookup;
use Throwable;

class RecordReferenceDataRead
{
    /**
     * A failed write is reported and dropped rather than failing the lookup.
     */
    public function handle(ReferenceDataRead $event): void
    {
        if (! config('telemetry.enabled')) {
            return;
        }

        try {
            CacheLookup::create(['dataset' => $event->dataset, 'outcome' => $event->outcome]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
