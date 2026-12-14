---
paths:
    - 'src/Verifier/**'
    - 'src/SilarhiCapBundle.php'
    - 'tests/Verifier/**'
    - 'tests/Fixtures/CapServerMock.php'
    - 'composer.json'
    - 'docs/src/content/docs/guides/self-hosting.md'
    - 'docs/src/content/docs/guides/api.md'
    - 'docs/src/content/docs/reference/services.mdx'
---

# Verifier: /siteverify, PSR-18, logging

- **Fails closed**: `CapVerifier::verify()` never throws; transport, 5xx and non-JSON answers are failed verifications.
- **Log levels**: `CapVerifier` logs the token errors a visitor causes (`TOKEN_ERRORS`) as `info`, any other rejection
  of the Cap server (wrong secret, rate limit...) as `error`. Forged tokens never reach Cap (`invalid-input-response`,
  `info`): one that is not UTF-8 (JSON cannot carry it) or that names another site key than the verify URL's (Cap
  would answer "Invalid site key or secret", as to a wrong secret).
- **PSR-18 like picasso-bundle**: `http_client` (default `psr18.http_client`), `request_factory` and `stream_factory`
  (default: the client, which `Psr18Client` also is). No implementation is required: the bundle requires
  `php-http/discovery` and the `psr/http-client-implementation` / `psr/http-factory-implementation` virtual packages,
  like openai-php/client or knplabs/github-api. Its Composer plugin (allowed by symfony/skeleton) installs
  `symfony/http-client` and `nyholm/psr7` when nothing provides them, so a bare `composer require` works and apps
  with Guzzle keep it. `php-http/discovery` provides both virtual packages itself, so Composer resolves without the
  plugin (`plugin-optional`): then nothing is installed, and `loadExtension()` throws a `LogicException` naming
  `symfony/http-client` when `http_client` is null and `Psr18Client` does not exist. Symfony checks PSR-17 only at
  runtime (`Psr18Client` falls back to `Http\Discovery\Psr17Factory`): do not add a build-time PSR-17 check. The
  bundle's own `composer.json` sets `allow-plugins.php-http/discovery: false`, its dev dependencies provide both. Tests go through the real chain: `framework.http_client.mock_response_factory`
  (`tests/Fixtures/CapServerMock.php`).
