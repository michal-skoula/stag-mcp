# Stagsistent

An MCP server and website connecting AI assistants to [IS-STAG](https://is-stag.zcu.cz),
the study information system of the University of West Bohemia: timetable, exam
terms and registration, grades, study plan, subjects, teachers, rooms and
notifications. Built on [Laravel MCP](https://laravel.com/docs/mcp). Not an
official university service.

STAG authorization happens once in the browser and the resulting ticket is stored
against your account, so clients never handle it. Clients authenticate to this app
either through OAuth (Claude.ai, ChatGPT and other remote MCP clients) or with a
personal bearer token (Claude Code, scripts).

## Self-hosting with Docker

```bash
cp .env.docker.example .env.docker   # set APP_URL to your public https address
docker compose --env-file .env.docker up -d
```

One container runs the web server, the queue worker and the scheduler on
`127.0.0.1:8080`. Put a TLS reverse proxy in front of it. Keys, the database and
everything else that must survive an update are in the `data` volume. The same
guide with every setting is on the running site at `/en/guides/self-hosting`.

## Development setup

```bash
composer setup
composer dev
```

`composer dev` runs the app on <http://127.0.0.1:8000>, and the MCP endpoint is a
route on it at `/mcp/stag`. There is no separate process to start.

Then, in the browser:

1. Register at `/register`.
2. On the dashboard, click **Authorize** under *Authorize IS-STAG*. Tick
   **Keep token valid for longer** unless you enjoy re-authorizing, because a
   standard STAG ticket dies after 30 minutes while a long one lasts 90 days.

## Connecting over OAuth

Clients that support remote MCP servers with OAuth need only the URL:

```
https://your-host/mcp/stag
```

The client finds everything else by itself. Its first unauthenticated request gets
a 401 whose `WWW-Authenticate` header points at
`/.well-known/oauth-protected-resource/mcp/stag`. That document names this app as
the authorization server. The client registers itself at `/oauth/register`, sends
you to a consent screen at `/oauth/authorize` (after you log in or register), and
swaps the code for tokens at `/oauth/token`. Access tokens last a day and the
client renews them with a refresh token that lasts 90 days.

Connected clients are listed under *Connected apps* on the dashboard, where
*Disconnect* revokes a client's tokens.

The OAuth server is [Laravel Passport](https://laravel.com/docs/passport), wired up
by laravel/mcp's `Mcp::oauthRoutes()`. Two things it needs:

- **Signing keys.** `composer setup` creates them in `storage/oauth-*.key`. On a
  server, run `php artisan passport:keys` once, or set `PASSPORT_PRIVATE_KEY` and
  `PASSPORT_PUBLIC_KEY`. Without keys the MCP route answers every request that has
  no valid personal token with a 500 instead of a 401.
- **A correct `APP_URL`.** The discovery documents are built from it, so a client
  that sees `http://localhost` there will try to authorize against itself.

## Connecting Claude Code

`.mcp.json` is committed and already points at the local server. It reads the
bearer token from your environment, so nothing secret is in the repo:

```json
"is-stag": {
    "type": "http",
    "url": "${STAG_MCP_URL:-http://127.0.0.1:8000}/mcp/stag",
    "headers": { "Authorization": "Bearer ${STAG_MCP_TOKEN}" }
}
```

Mint a token and export it:

```bash
php artisan mcp:token
# export STAG_MCP_TOKEN='1|...'
```

Restart Claude Code afterwards, since `.mcp.json` is read at startup. Check it
connected with `/mcp`.

The dashboard has the same thing with a copy button, and takes a name per client
so you can revoke one without disturbing the others. `mcp:token "OpenWebUI"` does
that from the CLI.

## Authentication, both layers

Two credentials are involved and they are easy to confuse:

|                       | What it is                       | Where it lives                |
|-----------------------|----------------------------------|-------------------------------|
| MCP client → this app | Sanctum personal token, or       | `personal_access_tokens`      |
|                       | Passport OAuth access token      | `oauth_access_tokens`         |
| this app → STAG       | STAG ticket, sent as `WSCOOKIE`  | `users.stag_token`, encrypted |

The MCP route runs `auth:sanctum,api`: Sanctum first, then Passport's guard.
Whichever matches becomes the default guard for the request, so tools resolve the
caller with a plain `#[CurrentUser]` and never name a guard.

STAG never reports when a ticket expires, so `users.stag_token_valid_until` is our
own estimate from the login flow, and a tool checks it before spending a request.

## The website

Czech at `/`, English under `/en`: what it does, guides (`/navody`), how to
self-host, privacy, terms and support. `/dashboard` links STAG, shows the
address to paste into an assistant and manages preferences and connections.
Settings for it are in `config/site.php`.

### The "try it" chat

Visitors chat with a made-up demo student; signed-in users can switch to their
own data. It only gets the read-only tools and stores no conversations. It is off
until a key and a model are set:

```ini
CHAT_PROVIDER=anthropic          # or openai, for any OpenAI-compatible API
CHAT_API_KEY=...
CHAT_MODEL=claude-haiku-5-5
# CHAT_BASE_URL=https://openrouter.ai/api/v1
```

Limits per visitor and a global daily cap are in `config/chat.php`.

### Demo account

`php artisan demo:account review@example.com` creates a sign-in that answers from
made-up data, for app directory reviewers or for showing the tools without a STAG
account.

## Writing a tool

Most of STAG's `rest2` surface answers anonymous callers, so a plain tool just
injects `StagClient` and calls it. For a service that demands a login, use the
trait and implement `handleForStagUser()` instead of `handle()`:

```php
class ListNotificationsTool extends Tool
{
    use RequiresStagLogin;

    protected function handleForStagUser(Request $request, StagClient $stag): ResponseFactory|Response
    {
        return Response::structured($stag->get('oznameni/list'));
    }
}
```

The trait resolves the user, refuses a missing or lapsed token with a message
saying how to fix it, and turns any `StagException` into a tool error.

Register the tool in `App\Mcp\Servers\StagMcpServer`.

## Testing

```bash
php artisan test        # everything
php artisan mcp:inspect # poke the server by hand in the MCP Inspector
```

`mcp:inspect` mints a token named *MCP Inspector*, then starts the inspector with
that token already in the `Authorization` header, so tools resolve a real user and
a real STAG ticket. Pass `--user` to pick the account and `--print` to get the
command without running it.

The `mcp:inspector` command from laravel/mcp opens the same UI on the same route
but sends no credentials, so every call there fails on *No authenticated user*
until you paste a token into its Authentication panel yourself.

## Running it in Docker

One container runs the web server on port 8080, the queue worker and the scheduler.
It speaks plain HTTP, so put a proxy that terminates TLS in front of it.

```bash
docker build -t stag-mcp .
docker run -d -p 127.0.0.1:8080:8080 -v stag-data:/data \
    -e APP_URL=https://stag.example.com stag-mcp
```

Every start runs the migrations and rebuilds the caches. If the database doesn't answer,
the container exits, so give it a restart policy.

| Variable | What it does |
|---|---|
| `APP_URL` | The public https address. Required. |
| `APP_KEY` | Generated into `/data` when unset. Set it to the old key when you bring an existing database, or the stored STAG tickets can't be read. |
| `PASSPORT_PRIVATE_KEY`, `PASSPORT_PUBLIC_KEY` | OAuth signing keys, always both. Generated into `/data` when unset. |
| `DB_CONNECTION` and the other `DB_*` | SQLite in `/data` by default. For MySQL set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD`. |
| `TRUSTED_PROXIES` | Whose `X-Forwarded-*` headers to believe. `*` in the image, so only your proxy should reach the port. |
| `PHP_INI_SCAN_DIR` | `:/app/docker/php` raises PHP's memory limit from 128 MB to 512 MB. Keep the colon. The teacher directory needs over 100 MB to load. |

Other settings are the ones in `.env.example`. Keep the volume on `/data`: it holds the keys and the
SQLite database.

`docker/heartbeat.sh` checks the app from inside the container and reports to a monitor. It does
nothing until `HEARTBEAT_URL` is set, and its header explains the rest. By default it asks for `/`,
which this app answers with 404, so set the checks too:

```ini
HEARTBEAT_CHECKS=/up /login /.well-known/oauth-protected-resource/mcp/stag proc:queue:work proc:schedule:work
```
