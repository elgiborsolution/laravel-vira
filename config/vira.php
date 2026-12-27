<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Driver
    |--------------------------------------------------------------------------
    |
    | "ephemeral" (default): the server mints a short-lived Gemini ephemeral auth
    | token and the Angular client opens the Gemini Live WebSocket directly with it.
    | The token is the security boundary, so the server API key must NOT be IP-locked.
    |
    | "proxy": the server relays the WebSocket itself (use when the key is IP-restricted).
    | Not implemented in 1.0 — POST /ai/vira/token returns 501 with a clear message.
    | The seam is here so an app can select it once the proxy ships.
    |
    */
    'driver' => env('VIRA_DRIVER', 'proxy'),

    /*
    |--------------------------------------------------------------------------
    | Proxy driver (vira-proxy)
    |--------------------------------------------------------------------------
    |
    | Used when driver=proxy. The browser gets a short-lived HS256 ticket (signed with `secret`,
    | shared with the @elgiborsolution/vira-proxy service) and connects to `ws_url`; the proxy
    | relays to Gemini with the server key from the whitelisted box. Required for an IP-restricted key.
    |
    */
    'proxy' => [
        'ws_url' => env('VIRA_PROXY_WS_URL', 'wss://vira.console.simamat.id/vira'),
        'secret' => env('VIRA_PROXY_SECRET', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Live session shape (returned to the client)
    |--------------------------------------------------------------------------
    */
    // Validated live on the target key: gemini-live-1 (half-cascade, reliable tool-calling, ID+EN).
    // For best TTS voice ("Puck"/native audio) try gemini-2.5-flash-native-audio-preview-* instead.
    'model' => env('VIRA_MODEL', 'gemini-live-1'),
    'voice' => env('VIRA_VOICE', 'Puck'),
    'ws_base_url' => env(
        'VIRA_WS_BASE_URL',
        'wss://generativelanguage.googleapis.com/ws/google.ai.generativelanguage.v1alpha.GenerativeService.BidiGenerateContent'
    ),

    /*
    |--------------------------------------------------------------------------
    | Token TTL
    |--------------------------------------------------------------------------
    |
    | Seconds an ephemeral token may send messages on its connection (Google's
    | expireTime). Capped by session_caps.max_seconds below. 10-30 min is typical.
    |
    */
    'token_ttl' => (int) env('VIRA_TOKEN_TTL', 1800),

    /*
    |--------------------------------------------------------------------------
    | Session caps (cost guard — Rp 500k/month budget)
    |--------------------------------------------------------------------------
    |
    | per_hour: a user may mint at most this many tokens per rolling hour (429 past it).
    | max_seconds: hard ceiling on token_ttl (a token can never outlive this).
    | new_session_window_seconds: how long the fresh token stays valid to START a session.
    |
    */
    'session_caps' => [
        'per_hour' => (int) env('VIRA_SESSION_CAP_PER_HOUR', 20),
        'max_seconds' => (int) env('VIRA_SESSION_MAX_SECONDS', 1800),
        'new_session_window_seconds' => (int) env('VIRA_SESSION_START_WINDOW', 120),
    ],

    /*
    |--------------------------------------------------------------------------
    | Gemini API (server-held secret)
    |--------------------------------------------------------------------------
    |
    | api_key: the server key. Never returned to the client and never logged.
    | auth_token_url: Google's ephemeral-token endpoint. v1alpha per the original
    |   integration; move to v1beta (/v1beta/auth_tokens) via env when you migrate.
    | timeout: outbound HTTP timeout in seconds. The call is not retried (non-idempotent).
    |
    */
    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'auth_token_url' => env('VIRA_GEMINI_AUTH_TOKEN_URL', 'https://generativelanguage.googleapis.com/v1alpha/auth_tokens'),
        'timeout' => (int) env('VIRA_GEMINI_TIMEOUT', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Tenant attribute
    |--------------------------------------------------------------------------
    |
    | User attribute (dot notation) holding the tenant key. Tools scope their fixed
    | queries by it server-side; the model/browser never supplies a tenant id.
    |
    */
    'tenant_attribute' => env('VIRA_TENANT_ATTRIBUTE', 'tenant_id'),

    /*
    |--------------------------------------------------------------------------
    | Permissions (Module.Resource.Action — rename per app)
    |--------------------------------------------------------------------------
    |
    | Create them with: php artisan authentication:sync-permissions Vira.Sessions.Create Vira.Tools.Run
    |
    */
    'permissions' => [
        'sessions' => ['create' => 'Vira.Sessions.Create'],
        'tools' => ['run' => 'Vira.Tools.Run'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    */
    'prefix' => env('VIRA_PREFIX', 'ai/vira'),
    'middleware' => ['api', 'auth:api'],

    /*
    |--------------------------------------------------------------------------
    | Tool registry (server-side allow-list)
    |--------------------------------------------------------------------------
    |
    | Only ViraTool classes listed here may be called via POST /ai/vira/tool.
    | Each runs a FIXED parameterised query; args are validated against its rules().
    |
    */
    'tools' => [
        ElgiborSolution\Vira\Tools\TopCustomers::class,
    ],

];
