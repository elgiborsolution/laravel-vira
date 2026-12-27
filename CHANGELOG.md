# Changelog

All notable changes to this project are documented here. Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions follow [SemVer](https://semver.org/).

## [1.0.0] - 2026-12-27

### Added

- Session token `POST /ai/vira/token` (permission `Vira.Sessions.Create`), two drivers, per-user
  hourly cap, shared response shape `{ token, expiresAt, wsBaseUrl, model, voice }`:
  - **`proxy` (default):** mints a short-lived HS256 ticket for the `@elgiborsolution/vira-proxy`
    sidecar (`vira.proxy.secret` shared), so an IP-restricted Gemini key never reaches the browser.
  - **`ephemeral`:** mints a single-use Gemini ephemeral token (uses `bidiGenerateContentSetup`, the
    field Google accepts; `liveConnectConstraints` is rejected). Outbound HTTP has a timeout and is
    never retried; the key is never returned or logged.
  - Default model `gemini-live-1`, voice `Puck` (validated live).
- Tier-B data-tool gateway `POST /ai/vira/tool` (permission `Vira.Tools.Run`): `ViraTool` contract,
  `ToolRegistry` allow-list, per-tool arg validation, and the example `TopCustomers` tool running a
  fixed, parameterised, tenant-scoped query.
- Eval logging: `vira_eval_logs` migration + model and `POST /ai/vira/eval` ("Lapor Bug/Data").
- `ViraServiceProvider`: publishes `config/vira.php`, loads routes/migrations, registers the tool
  registry singleton. `driver` config seam for a future `proxy` mode (returns 501 for now).
