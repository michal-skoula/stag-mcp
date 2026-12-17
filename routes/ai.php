<?php

use App\Mcp\Servers\StagMcpServer;
use Laravel\Mcp\Facades\Mcp;

/*
 * OAuth discovery (RFC 9728 and RFC 8414 metadata) and dynamic client
 * registration at /oauth/register. Passport serves /oauth/authorize and
 * /oauth/token itself.
 */
Mcp::oauthRoutes();

/*
 * Sanctum first, for personal tokens minted on the dashboard or with
 * mcp:token. Then the Passport guard, for clients that went through OAuth.
 */
Mcp::web('/mcp/stag', StagMcpServer::class)
    ->middleware('auth:sanctum,api')
    ->name('mcp.stag');
