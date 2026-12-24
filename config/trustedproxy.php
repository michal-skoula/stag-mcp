<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted proxies
    |--------------------------------------------------------------------------
    |
    | Reverse proxies to believe about HTTPS and client IPs, comma separated, or
    | "*". Laravel's TrustProxies middleware reads this. Unset, it changes nothing.
    |
    */

    'proxies' => env('TRUSTED_PROXIES'),

];
