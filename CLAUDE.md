# CLAUDE.md

This file provides guidance for Claude Code when working on the Cap Bundle project.

## Project Overview

Cap Bundle integrates [Cap](https://trycap.dev), a self-hosted proof-of-work CAPTCHA, into Symfony forms, the way
KarserRecaptcha3Bundle does for reCAPTCHA: `CapType` renders the widget, the `Cap` constraint redeems the token against
the `/siteverify` endpoint of the Cap Standalone server. The JavaScript of `assets/` makes it work with Turbo, SPAs,
Stimulus or no build step at all.

## Tech Stack

- **Language**: PHP 8.2+, TypeScript (`assets/`)
- **Framework**: Symfony 6.4 / 7.x / 8.x (`symfony/form`, `symfony/validator`), PSR-18 / PSR-17 for `/siteverify`
  (Symfony's `psr18.http_client` by default, which needs `symfony/http-client` and a PSR-17 implementation:
  `php-http/discovery` installs both when the application has none)
- **Dev**: `symfony/config`, `symfony/dependency-injection`, `symfony/http-kernel` (the bundle class and the profiler
  panel: only a kernel loads them, and a kernel has them; `conflict` keeps them at 6.4+), `symfony/framework-bundle`,
  `symfony/twig-bundle`, `symfony/web-profiler-bundle` (functional tests)
- **Optional**: `symfony/twig-bundle` (form theme), `symfony/asset` (versioned script URL), StimulusBundle
- **JavaScript**: `@hotwired/stimulus` (optional peer); `cap-widget` and `@cap.js/wasm` are dev dependencies the build
  copies to `public/widget/`; built with tsdown, tested with Vitest and Playwright

## Repository Structure

```
src/
├── Form/CapType.php         # The field: view vars, options (mode, site_key, locale, worker_count, troubleshooting_url,
│                            #   i18n, csp_nonce, haptics, floating_position, floating_offset)
├── Form/CapMode.php         # Enum of the mode option (Checkbox, Floating, Invisible); the normalizer takes its values
├── Validator/               # Cap constraint (#[Cap], siteKey) and CapValidator (enabled: false accepts everything;
│                            #   a ServiceLocator of the verifiers of cap.site_keys)
├── Verifier/                # CapVerifierInterface, CapVerifier (PSR-18 client + PSR-17 factories, never throws),
│                            #   VerificationResult, TestCapVerifier (cap.test_tokens), TraceableCapVerifier +
│                            #   TracedVerification (cap.profiler)
├── DataCollector/           # CapDataCollector: the profiler panel (cap.profiler, false by default)
└── SilarhiCapBundle.php     # `cap:` configuration tree (extensionAlias), `cap.*` services, prepends the form theme
                             #   and the AssetMapper path
templates/form/cap_widget.html.twig  # silarhi_cap_widget block: <cap-widget>, <div hidden><cap-widget> (floating) or
                                     #   <input type="hidden"> + <script type="module">
templates/Collector/cap.html.twig    # The profiler panel (extends @WebProfiler)
translations/                # validators.<locale>.xlf: cap.validation.missing / cap.validation.invalid (keys, not
                             #   English sentences: the translator is needed)
assets/
├── src/core.ts              # install(), configure(), loadWidget(), solve(), reset(): listeners delegated to the
│                            #   document. Knows no framework: anything Turbo-specific (or htmx...) goes in an adapter
├── src/connect.ts           # connect(): install + adapters + configure + loadWidget (imports the URL of
│                            #   data-silarhi-cap-script, not the npm package), for any listener library
├── src/controller.ts        # Stimulus controller (silarhi--cap-bundle--cap): connect() on connect
├── src/adapters/            # Opt-in framework adapters: turbo.ts (installTurbo), live.ts (installLive),
│                            #   index.ts (installAdapters: data-silarhi-cap-adapters, from cap.adapters)
├── src/auto.ts              # Built to public/cap.js: install + connect() of the first challenge
├── scripts/copy-widget.mjs  # Run by `pnpm build`: copies cap-widget and @cap.js/wasm to public/widget/, fails when
│                            #   the WASM version cap-widget expects is not the one installed
├── src/index.ts             # npm entry (@silarhi/cap-bundle)
├── dist/                    # Built, committed: StimulusBundle, AssetMapper and bundlers read it
└── test/                    # Vitest (jsdom) with fake <cap-widget> and Cap
public/cap.js                # Built, committed: assets:install copies public/ to public/bundles/silarhicap/
public/widget/               # Built, committed: cap.min.js, cap_wasm_bg.wasm, hashwx.wasm, their LICENSE
tests/                       # PHPUnit: `unit` suite (Verifier/, Validator/, Form/: StandaloneCapTypeTest wires
                             #   everything by hand; SilarhiCapBundleTest, group `bundle`), `functional` suite
                             #   (Functional/: TestKernel per environment: test, disabled, custom)
```

## Build & Test Commands

```bash
composer install
vendor/bin/phpunit
vendor/bin/phpstan analyse                  # level max
vendor/bin/php-cs-fixer fix --dry-run --diff
vendor/bin/rector process --dry-run
composer validate --strict && composer normalize --dry-run

cd assets
pnpm install
pnpm test && pnpm lint && pnpm typecheck
pnpm build                                  # commit assets/dist and public/cap.js with the source
```

## CI/CD

- **Laminas CI Matrix Action** (`.github/workflows/continuous-integration.yml`): PHPUnit on every supported PHP, lowest
  and latest dependencies, PHPStan, PHP CS Fixer, composer checks and "PHPUnit without the bundle
  dependencies" (`.laminas-ci.json`). The latter removes the framework, the Twig and profiler bundles,
  `symfony/config`, `symfony/dependency-injection` and `symfony/http-kernel`, then runs the `unit` suite without the
  `bundle` group (`SilarhiCapBundleTest`). The `functional` suite (its `KernelTestCase` cannot even load without the
  framework) is left out
- PHPStan runs in the matrix (lowest PHP, latest dependencies) and on the latest PHP ("PHPStan on the latest PHP" in `.laminas-ci.json`): ignore an error inline with `@phpstan-ignore`, or in `phpstan.neon` with `reportUnmatched: false` when only one of the two setups reports it
- Jobs `Lint`, `Test`, `Build` run in `assets/`; `Build` fails when the committed built files differ from a fresh build
- Job `E2E`: Playwright (`assets/e2e`) against a `tiago2/cap` service container (pinned, Renovate bumps it), through
  `tests/E2E/E2eKernel.php` served by `php -S tests/E2E/router.php`; `tests/E2E/create-site-key.sh` creates the site key
- The `main` ruleset requires the `CI passed` job; coverage is published to the `badges` branch
- Documentation site (`.github/workflows/docs.yml`): the reusable `silarhi/docs-kit` workflow builds `docs/` and
  deploys it to GitHub Pages (cap-bundle.silarhi.dev) from `main`
- pnpm everywhere (root for the git hooks, `assets/`, `docs/`, each with its own lockfile), pinned by `packageManager`

## Architecture Notes

- **The widget posts the token itself.** `<cap-widget>` replaces its light DOM with
  `<input type="hidden" name="<data-cap-hidden-field-name>">` when it connects: the template sets that name to the
  field's `full_name`, so the checkbox mode needs no JavaScript of ours to submit. Never render the input inside it.
- **Invisible mode is a hidden input, not a hidden widget.** `<cap-widget>`'s shadow CSS sets `:host { display:
inline-block }`, which beats the `hidden` attribute, and inline styles break strict CSPs. The input is solved with
  Cap's programmatic mode (`new Cap()`), whose hidden widget lives on `<html>`: `createInvisibleCap()` removes those
  of inputs no longer in the page.
- **Framework-agnostic core, opt-in adapters.** `core.ts` only uses the DOM and browser events. A framework's needs
  live in `adapters/<name>.ts` (an idempotent `install<Name>()`, its own `Symbol.for()` guard), registered by name in
  `adapters/index.ts` and in the `enumPrototype()` of `cap.adapters`, exported as `@silarhi/cap-bundle/<name>`.
- **Delegation, not lifecycles.** `install()` adds one capture-phase `submit` listener to the document: it sees forms
  Turbo Drive, Turbo Frames or any SPA inserted, before Turbo and the application's listeners. It stops the event,
  solves, then `requestSubmit(submitter)`. A failed solve submits all the same (once, through `bypassedForms`) so that
  the server answers with its error. `Symbol.for('@silarhi/cap-bundle')` keeps it idempotent across copies of the
  module (public/cap.js and an application bundle).
- **Floating mode is a hidden wrapper.** `<div data-silarhi-cap-floating hidden>` around the widget (its own
  `display` beats `hidden`); the submit handling unhides it, places it with `position: absolute` through the CSSOM
  (CSP-safe, unlike a style attribute) next to the submitter, solves, hides it 500 ms after. Never `required`: the
  browser refuses to submit a form whose required control is not focusable. Cap's `cap-floating.js` is not used.
- **Site keys**: `endpoint` / `secret_key` / `verify_url` are the `default` site key (a reserved name),
  `site_keys.<name>` the others: a `cap.verifier.<name>` each, aliased for autowiring (`<name>.cap_verifier`), in the
  locator of `CapValidator`; `CapType` gets their endpoints. `test_tokens` replaces every verifier with
  `TestCapVerifier` (refused in `prod`), `profiler` decorates each with `TraceableCapVerifier`.
- **Log levels**: `CapVerifier` logs the token errors a visitor causes (`TOKEN_ERRORS`) as `info`, any other rejection
  of the Cap server (wrong secret, rate limit...) as `error`. Forged tokens never reach Cap (`invalid-input-response`,
  `info`): one that is not UTF-8 (JSON cannot carry it) or that names another site key than the verify URL's (Cap
  would answer "Invalid site key or secret", as to a wrong secret).
- **Events**: `cap:solving` / `cap:solved` / `cap:failed` on the form with `{ fields }` (and `error`, from the
  widget's `error` events), `cap:progress` forwarded from the widget's `progress` (a capture listener on the document
  for widgets, the `Cap` instance for invisible inputs, whose widget lives on `<html>`).
- **`solve()` returns at once while a solve is running** (the visitor clicked): `solveWidget()` waits for the widget's
  `solve` / `error` events instead of the promise.
- **Live Components validate on every re-render** (`ComponentWithFormTrait::submitFormOnRender()` submits the whole
  form): a token in the component's data is redeemed by the next re-render. The live adapter keeps it out (CapType
  adds `data-live-ignore`, no `change` event is ever dispatched), `set(model, token, false)` it on submit so that it
  rides with the action request only, and resets it, in the DOM and the data, when `set()`'s promise resolves.
- **Tokens are single-use**: the core clears them on a bfcache `pageshow`; the Turbo adapter on `turbo:submit-end`
  and `turbo:before-cache`.
- **Script loading**: the form renders `<script type="module" src="/bundles/silarhicap/cap.js">`. Modules run once per
  page however many times they are inserted (Turbo re-inserts body scripts on each visit). It imports `widget.script`
  itself, after `configure()`, because the widget reads `window.CAP_CSS_NONCE` when it connects.
- **Env vars by default**: `endpoint` and `secret_key` default to `%env(CAP_ENDPOINT)%` and `%env(CAP_SECRET_KEY)%`,
  so a `composer require` without Flex (or without its recipe, in symfony/recipes-contrib) does not break `cache:clear`. As they may be env placeholders, their
  trailing slash is normalized at runtime (`CapVerifier::fromEndpoint()`, `CapType::buildView()`), never in
  `loadExtension()`.
- **`exports` of `assets/package.json` keep `./package.json` and `./dist/*`**: Symfony Reprise and
  `@symfony/stimulus-bridge` resolve `<package>/package.json`, then `<package>/<main of the controller>`; without
  them the build fails with "cannot find @silarhi/cap-bundle/package.json".
- **Fails closed**: `CapVerifier::verify()` never throws; transport, 5xx and non-JSON answers are failed verifications.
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
- Optional services (`assets.packages`, `request_stack`, `logger`) are injected with `ignoreOnInvalid()`.
- **Usable without a kernel** (README and installation guide, "Without the bundle"): only `SilarhiCapBundle.php`
  may use `symfony/config`, `symfony/dependency-injection` or `symfony/http-kernel`, plus `CapDataCollector`, which
  extends HttpKernel's `DataCollector` but is only registered for the profiler (`cap.profiler`), so only a kernel
  loads it. Everything else is built by hand by applications without one: keep its constructors usable that way, and
  require in `composer.json` every package it imports (`psr/container` for the site key locator of `CapValidator`,
  `symfony/service-contracts` for `ResetInterface`...). `symfony/asset` and `symfony/stopwatch` stay suggestions:
  nullable collaborators, never loaded unless given. Tests use `tests/Fixtures/ServiceLocator.php` as a PSR-11
  container, not the one of `symfony/dependency-injection`.

## Coding Conventions

- Strict types everywhere, PSR-4 under `Silarhi\CapBundle\`, PHP-CS-Fixer `@Symfony` + `@Symfony:risky`, PHPStan max
- Rector targets PHP 8.2 (deadCode, codeQuality, typeDeclarations)
- TypeScript: Biome (4 spaces, single quotes, no semicolons, 120 columns)

### Dependency Constraints

- **Integration libraries** (`symfony/*`, `twig/twig`) keep **wide version ranges** (`^6.4 || ^7.0 || ^8.0`) so the CI
  matrix tests from the lowest to the latest supported versions. Never bump their floors to the installed version.
- **QA tools** are bumped via `composer bump:tools`. Do not add `config.bump-after-update`.
- The bundle ships the widget: `cap-widget` and `@cap.js/wasm` (one Renovate group) are copied to `public/widget/`
  by `pnpm build`. On Renovate's branches, `.github/workflows/widget.yml` commits the rebuilt files with
  `GITHUB_TOKEN`, then dispatches the CI (the `pull_request` runs of that push wait for a manual approval), whose E2E
  job tests the new widget. The dispatched run skips the Laminas matrix, which aborts on `workflow_dispatch`. By hand:
  bump both, `pnpm build`, commit the result.

## API Documentation

Update the documentation when adding or modifying public API: form options, configuration options, the
constraint, the verifier, the JavaScript exports and events (`cap:solving`, `cap:solved`, `cap:failed`).

1. **`docs/`** — the documentation site (cap-bundle.silarhi.dev). Keep `README.md` short.
2. **`CLAUDE.md`** — Repository Structure, Architecture Notes.
3. **PHPDoc blocks** — on interfaces and services.
4. **`CHANGELOG.md`** — an entry in the top section, titled with the next release (`## [X.Y.Z] - Unreleased`, link
   `[X.Y.Z]: …/compare/vA.B.C...vX.Y.Z`), [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) sections,
   **BC break:** prefix. Skip dependency bumps, CI and tooling changes.

## Releases

Lightweight tag `vX.Y.Z` on `origin/main` once CI is green, with a GitHub release whose notes follow the
`CHANGELOG.md` entry. Packagist updates from the GitHub hook. The JavaScript ships with the Composer package, and
`.github/workflows/publish.yml` publishes `@silarhi/cap-bundle` to npm when the GitHub release is published (the tag
sets its version).
