# elgibor-solution/laravel-vira

Backend for Vira, an in-app realtime AI voice assistant (Google Gemini Live API) for Elgibor Angular
ERP frontends. Namespace `ElgiborSolution\Vira`.

## Install

```bash
composer require elgibor-solution/laravel-vira
php artisan vendor:publish --tag=vira-config
php artisan vendor:publish --tag=vira-migrations && php artisan migrate
```

Provider `ElgiborSolution\Vira\ViraServiceProvider` is auto-discovered. Requires `GEMINI_API_KEY`.

## Routes

All under `config('vira.prefix')` (`ai/vira`) + `config('vira.middleware')` (`['api','auth:api']`):

| Method + path | Controller | Permission |
|---|---|---|
| `POST /ai/vira/token` | `Http\Controllers\TokenController` | `Vira.Sessions.Create` |
| `POST /ai/vira/tool` | `Http\Controllers\ToolController` | `Vira.Tools.Run` |
| `POST /ai/vira/eval` | `Http\Controllers\EvalController` | auth only |

## Public API

| Class | Purpose |
|---|---|
| `ViraServiceProvider` | Merges `config/vira.php`, loads routes + migrations, singletons `ToolRegistry`. Publish tags `vira-config`, `vira-migrations`. |
| `Gemini\EphemeralTokenClient` | `mint(): array{token,expiresAt}`. POSTs `vira.gemini.auth_token_url` with `x-goog-api-key` header, body `{uses:1, expireTime, newSessionExpireTime, liveConnectConstraints.model}`; timeout, no retry; token from the response `name` field. Never logs the key. |
| `Tools\ViraTool` | Contract: `name()`, `schema()` (Gemini function-declaration params), `rules()` (arg validation), `handle(array $args, Authenticatable $user): mixed` (fixed parameterised tenant-scoped query). |
| `Tools\ToolRegistry` | Singleton allow-list from `config('vira.tools')`: `has()`, `get()`, `all()`. Unknown name = rejected. |
| `Tools\TopCustomers` | Example tool `top_customers`; reads `vira_demo_customers` scoped by the user's tenant, bounded `limit`. |
| `Models\ViraEvalLog` | `vira_eval_logs`; append-only, `created_at` only. Columns: user_id, tenant, session_id, tool, args(json), result(json), flagged(bool). |

## Config

`config/vira.php`, key `vira`: `driver` (ephemeral|proxy), `model`, `voice`, `ws_base_url`,
`token_ttl`, `session_caps` (per_hour, max_seconds, new_session_window_seconds), `gemini`
(api_key `GEMINI_API_KEY`, auth_token_url, timeout), `tenant_attribute`, `permissions`
(`sessions.create`→`Vira.Sessions.Create`, `tools.run`→`Vira.Tools.Run`), `middleware`, `tools`.

## Permissions

`Vira.Sessions.Create` (mint token), `Vira.Tools.Run` (call a tool). Rename in config.
`php artisan authentication:sync-permissions Vira.Sessions.Create Vira.Tools.Run`.

## Invariants (do not break)

- `GEMINI_API_KEY` is server-only: never returned to the client, never logged (only the HTTP status
  on failure). It goes in the `x-goog-api-key` header, never the URL.
- Token mint has a timeout and is NOT retried (a retry could mint a second billable token).
- Per-user hourly mint cap (`session_caps.per_hour`, `RateLimiter`) and `token_ttl` ceiling
  (`session_caps.max_seconds`) are the budget guard; `uses:1` makes the token single-session.
- Tool gateway: the `tool` name must be in the registry allow-list; `args` are validated against the
  tool's `rules()`; `handle()` builds no SQL/table/column/tenant from input — identifiers are fixed
  constants/allow-list, the tenant comes from `$user`, values are bindings.
- `proxy` driver is a seam only: `POST /ai/vira/token` returns 501 until it is implemented; the
  token/tool/eval contract does not change when it is.
- Eval logs are append-only (`created_at` only); args/result are size-capped; no server secret stored.

## Working on this repo

- Run PHP via the isolated container: `~/work/tools/xphp /work/tools/composer.phar install`,
  `~/work/tools/xphp vendor/bin/phpunit`, `~/work/tools/xphp vendor/bin/phpstan analyse --memory-limit=1G`.
- `composer test` (PHPUnit + Orchestra Testbench, base `tests/TestCase.php` with an in-memory user and
  session-backed `api` guard), `composer analyse` (PHPStan level 5 + baseline), `composer validate
  --strict`, `composer audit`, `php bin/esol-lint readme README.md`.
- CI (`.github/workflows/ci.yml`): PHP 8.3/8.4 × Laravel 12/13; analyse + README lint in the 8.4/13 cell.
- CHANGELOG.md (Keep a Changelog); SemVer; tags without prefix. Breaking = major.

### Gemini ephemeral-token shape (assumptions)

Google's current docs document `/v1beta/auth_tokens` (key in `x-goog-api-key`, body `{uses, expireTime,
newSessionExpireTime, ...}`, token returned under `name` e.g. `auth_tokens/...`). The default
`gemini.auth_token_url` is the originally specified `/v1alpha/auth_tokens`; both the URL and the model
constraint are config-driven, so moving to v1beta is an env change. Tests mock the HTTP call and never
hit the network.
