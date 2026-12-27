# Changelog

All notable changes to this project are documented here. Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions follow [SemVer](https://semver.org/).

## [1.0.0] - 2026-12-27

### Added

- Ephemeral token mint `POST /ai/vira/token` (permission `Vira.Sessions.Create`): mints a short-lived,
  single-use Gemini ephemeral auth token from the server-held API key, with per-user hourly cap and
  TTL capped by `session_caps.max_seconds`. Outbound HTTP has a timeout and is never retried; the key
  is never returned or logged.
- Tier-B data-tool gateway `POST /ai/vira/tool` (permission `Vira.Tools.Run`): `ViraTool` contract,
  `ToolRegistry` allow-list, per-tool arg validation, and the example `TopCustomers` tool running a
  fixed, parameterised, tenant-scoped query.
- Eval logging: `vira_eval_logs` migration + model and `POST /ai/vira/eval` ("Lapor Bug/Data").
- `ViraServiceProvider`: publishes `config/vira.php`, loads routes/migrations, registers the tool
  registry singleton. `driver` config seam for a future `proxy` mode (returns 501 for now).
