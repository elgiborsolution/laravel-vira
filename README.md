# elgibor-solution/laravel-vira

Backend for **Vira**, an in-app realtime AI voice assistant (Google Gemini Live API) for Elgibor
Angular ERP frontends. The browser opens the Gemini Live WebSocket; this package owns the two
things the server must never hand to the browser:

1. **Ephemeral token mint** (`POST /ai/vira/token`) — turns the server-held Gemini API key into a
   short-lived, single-use ephemeral token the client connects with. The key never leaves the server.
2. **Tier-B data-tool gateway** (`POST /ai/vira/tool`) — the model asks for data by tool name; the
   server runs a fixed, parameterised, tenant-scoped query from an allow-list. The model/browser
   never supplies SQL, table, column or tenant id.

Plus eval logging (`POST /ai/vira/eval`) for "Lapor Bug/Data". Namespace `ElgiborSolution\Vira`.

## Installation

```bash
composer require elgibor-solution/laravel-vira
php artisan vendor:publish --tag=vira-config       # config/vira.php
php artisan vendor:publish --tag=vira-migrations   # vira_eval_logs
php artisan migrate
```

The provider `ElgiborSolution\Vira\ViraServiceProvider` is auto-discovered. Set `GEMINI_API_KEY` in
`.env`.

## Configuration

`config/vira.php`:

| Key | Purpose |
|---|---|
| `driver` | `ephemeral` (default) or `proxy` (not implemented — see Drivers). |
| `model` / `voice` / `ws_base_url` | Returned to the client so it can open the Live socket. |
| `token_ttl` | Seconds the token may send messages (Google `expireTime`), capped by `session_caps.max_seconds`. |
| `session_caps.per_hour` | Max tokens a user may mint per rolling hour (429 past it). Cost guard. |
| `session_caps.max_seconds` | Hard ceiling on `token_ttl`. |
| `session_caps.new_session_window_seconds` | How long a fresh token stays valid to *start* a session. |
| `gemini.api_key` | `GEMINI_API_KEY`. Server-held. Never returned, never logged. |
| `gemini.auth_token_url` | Google's ephemeral-token endpoint (default v1alpha; see Drivers). |
| `gemini.timeout` | Outbound HTTP timeout (seconds). The mint is **not** retried (non-idempotent). |
| `tenant_attribute` | User attribute holding the tenant key; tools scope by it server-side. |
| `permissions` | Ability names (see Permissions) — rename per app. |
| `middleware` | Route-group middleware (default `['api','auth:api']`). |
| `tools` | Allow-list of `ViraTool` classes callable via `/ai/vira/tool`. |

### Routes

All under `config('vira.prefix')` (default `ai/vira`) with `config('vira.middleware')`:

| Method + path | Permission | Purpose |
|---|---|---|
| `POST /ai/vira/token` | `Vira.Sessions.Create` | Mint an ephemeral Gemini token. |
| `POST /ai/vira/tool` | `Vira.Tools.Run` | Run an allow-listed data tool. |
| `POST /ai/vira/eval` | *(auth only)* | Flag a bad answer. |

`POST /ai/vira/token` returns:

```json
{ "token": "auth_tokens/...", "expiresAt": "2026-12-27T10:30:00Z",
  "model": "gemini-2.0-flash-live-001", "wsBaseUrl": "wss://...BidiGenerateContent", "voice": "Aoede" }
```

The client connects to `wsBaseUrl` passing `token` as the Live API access token (per Google:
`?access_token=<token>` or `Authorization: Token <token>`).

### Drivers

- **`proxy` (default, built):** the server mints a short-lived **HS256 ticket** (signed with
  `vira.proxy.secret`, shared with the `@elgiborsolution/vira-proxy` sidecar) and returns
  `wsBaseUrl` = the proxy. The proxy relays the WebSocket to Gemini with the raw key from a
  whitelisted box, so the key stays server-side. **Required when the Gemini key is IP-restricted**
  (ephemeral tokens are blocked by that restriction — verified live). Ticket claims:
  `{ sub, tenant, model, max_seconds, iat, exp }`.
- **`ephemeral` (built):** the client connects to Gemini directly with a minted ephemeral token.
  The token *is* the security boundary, so the server API key must **not** be IP-locked. Google's
  recommended model for browser clients when you can drop the IP restriction.

Both drivers share the same auth gate, per-hour session cap, and response shape
(`{ token, expiresAt, wsBaseUrl, model, voice }`); switching is a one-line `VIRA_DRIVER` change.

### Data tools (Tier-B gateway)

A tool is a class implementing `ElgiborSolution\Vira\Tools\ViraTool`:

```php
interface ViraTool {
    public function name(): string;                 // snake_case name the model calls
    public function schema(): array;                // Gemini function-declaration params
    public function rules(): array;                 // Laravel validation rules for args
    public function handle(array $args, Authenticatable $user): mixed; // fixed, tenant-scoped query
}
```

Register it in `vira.tools`. The gateway rejects any `tool` not in that list, validates `args`
against `rules()`, then calls `handle()`. The tool owns its table/column identifiers (fixed
constants or an allow-list) and reads the tenant from `$user` — never from the request. The shipped
example `Tools\TopCustomers` (`top_customers`) reads a host-provided `vira_demo_customers` table and
shows the pattern; replace it with tools against your real schema.

## Permissions

`Module.Resource.Action`, module `Vira`. Names live in `config('vira.permissions')` and are
guardable by any system that resolves these abilities (e.g. `elgibor-solution/laravel-authentication`
via `Gate::before`); apps without it define Gates.

| Config key | Ability | Allows |
|---|---|---|
| `sessions.create` | `Vira.Sessions.Create` | Mint an ephemeral token (start a voice session). |
| `tools.run` | `Vira.Tools.Run` | Call a data tool. |

Create them:

```bash
php artisan authentication:sync-permissions Vira.Sessions.Create Vira.Tools.Run
```

## Events

None fired.

## Testing

```bash
composer test        # PHPUnit + Orchestra Testbench
composer analyse     # PHPStan level 5 + baseline
composer validate --strict && composer audit
php bin/esol-lint readme README.md
```

Tests cover: token auth/permission denial, successful mint (Google HTTP mocked — the key is never in
the request URL or the logs), no-retry on failure, the per-hour session cap, tool allow-list and
arg-validation rejection, tenant-scoped tool execution with bound parameters, and eval-log writes.

## Upgrading

1.0.0 is the first release; no upgrade steps.

## Security notes

- The Gemini API key is server-only: never returned to the client, never logged (not even on a failed
  mint — only the HTTP status is recorded).
- The token mint has an outbound timeout and is **not** retried (a retry could mint a second billable
  token).
- The tool gateway never builds SQL, table, column or tenant id from request data; tools use bindings
  and fixed identifiers, and scope by the server-resolved tenant.
- Per-user hourly mint cap guards the voice-API budget.

## License

Apache-2.0. See [LICENSE](LICENSE).
