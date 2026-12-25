<?php

namespace App\Services\Stag;

use App\Clients\StagHttpClient;
use App\Contracts\StagClient;
use App\Models\User;

/**
 * The one place a STAG client is made for a user, so a test or the demo
 * account can swap what it talks to without touching any tool.
 */
class StagClientFactory
{
    public function for(User $user): StagClient
    {
        return new StagHttpClient($user);
    }
}
