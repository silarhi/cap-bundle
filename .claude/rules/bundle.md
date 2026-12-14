---
paths:
    - 'src/SilarhiCapBundle.php'
    - 'src/Validator/**'
    - 'src/DataCollector/**'
    - 'src/Verifier/TestCapVerifier.php'
    - 'src/Verifier/TraceableCapVerifier.php'
    - 'templates/Collector/**'
    - 'tests/SilarhiCapBundleTest.php'
    - 'tests/Validator/**'
    - 'tests/DataCollector/**'
    - 'tests/Verifier/TestCapVerifierTest.php'
    - 'tests/Fixtures/TestKernel.php'
    - 'tests/Functional/**'
    - 'docs/src/content/docs/getting-started/configuration.md'
    - 'docs/src/content/docs/reference/configuration.mdx'
    - 'docs/src/content/docs/reference/services.mdx'
    - 'docs/src/content/docs/guides/testing.md'
---

# Bundle configuration and wiring

- **Site keys**: `endpoint` / `secret_key` / `verify_url` are the `default` site key (a reserved name),
  `site_keys.<name>` the others: a `cap.verifier.<name>` each, aliased for autowiring (`<name>.cap_verifier`), in the
  locator of `CapValidator`; `CapType` gets their endpoints. `test_tokens` replaces every verifier with
  `TestCapVerifier` (refused in `prod`), `profiler` decorates each with `TraceableCapVerifier`.
- **Env vars by default**: `endpoint` and `secret_key` default to `%env(CAP_ENDPOINT)%` and `%env(CAP_SECRET_KEY)%`,
  so a `composer require` without Flex (or without its recipe, in symfony/recipes-contrib) does not break `cache:clear`. As they may be env placeholders, their
  trailing slash is normalized at runtime (`CapVerifier::fromEndpoint()`, `CapType::buildView()`), never in
  `loadExtension()`.
- Optional services (`assets.packages`, `request_stack`, `logger`) are injected with `ignoreOnInvalid()`.
