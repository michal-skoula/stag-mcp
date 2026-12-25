<?php

namespace App\Services\Stag;

use App\Clients\StagHttpClient;
use App\Contracts\StagClient;
use App\Models\User;
use App\Services\Demo\DemoStagClient;

/**
 * The one place a STAG client is made for a user, so a test or the demo
 * account can swap what it talks to without touching any tool.
 */
class StagClientFactory
{
    public function for(User $user): StagClient
    {
        /* The public half of the demo goes through a client with no ticket at all. */
        return $user->is_demo
            ? new DemoStagClient($user, new StagHttpClient(new User))
            : new StagHttpClient($user);
    }
}
