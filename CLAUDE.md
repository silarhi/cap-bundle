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
- pnpm everywhere (root for the git hooks, `assets/`, `docs/`, each with its own lockfile), pinned by `packageManager`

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
assets/                      # npm companion (@silarhi/cap-bundle): layout in .claude/rules/javascript.md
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

## Architecture Notes

- **Usable without a kernel** (README and installation guide, "Without the bundle"): only `SilarhiCapBundle.php`
  may use `symfony/config`, `symfony/dependency-injection` or `symfony/http-kernel`, plus `CapDataCollector`, which
  extends HttpKernel's `DataCollector` but is only registered for the profiler (`cap.profiler`), so only a kernel
  loads it. Everything else is built by hand by applications without one: keep its constructors usable that way, and
  require in `composer.json` every package it imports (`psr/container` for the site key locator of `CapValidator`,
  `symfony/service-contracts` for `ResetInterface`...). `symfony/asset` and `symfony/stopwatch` stay suggestions:
  nullable collaborators, never loaded unless given. Tests use `tests/Fixtures/ServiceLocator.php` as a PSR-11
  container, not the one of `symfony/dependency-injection`.
- The rest of the architecture notes live in the topic rules below.

## Coding Conventions

- Strict types everywhere, PSR-4 under `Silarhi\CapBundle\`, PHP-CS-Fixer `@Symfony` + `@Symfony:risky`, PHPStan max
- Rector targets PHP 8.2 (deadCode, codeQuality, typeDeclarations)

## Topic Rules

Detailed conventions live in `.claude/rules/` and load automatically when a matching file is read. When planning or
starting something new before opening such a file, read the rule first.

| Rule               | Covers                                                                  | Loads with                                                                |
| ------------------ | ----------------------------------------------------------------------- | ------------------------------------------------------------------------- |
| `form-widget.md`   | Checkbox / invisible / floating modes, token field, script loading      | `src/Form`, `templates/form`, `assets/src/{core,auto}.ts`, their tests    |
| `javascript.md`    | `assets/` layout, core, adapters, events, Live Components, `exports`    | `assets/{src,test,e2e,dist,scripts}`, `assets/*` configs, `public/cap.js` |
| `bundle.md`        | Site keys, `test_tokens`, profiler, env var defaults, optional services | `src/SilarhiCapBundle.php`, `src/Validator`, `src/DataCollector`, tests   |
| `verifier.md`      | Fails closed, log levels, PSR-18 / PSR-17 and `php-http/discovery`      | `src/Verifier`, `tests/Verifier`, `CapServerMock`, `composer.json`        |
| `dependencies.md`  | Version ranges, `bump:tools`, shipped widget and its Renovate flow      | `composer.json`, `renovate.json`, `assets/package.json`, `public/widget`  |
| `ci.md`            | Laminas matrix, "without the bundle" job, JS and E2E jobs, docs deploy  | `.github`, `.laminas-ci.json`, `phpstan.neon`, `tests/E2E`, `assets/e2e`  |
| `documentation.md` | Where to document public API, CHANGELOG entries                         | `docs/src`, `README.md`, `CHANGELOG.md`                                   |
| `releases.md`      | Tag, GitHub release, Packagist, npm publish                             | `CHANGELOG.md`, `.github/workflows/publish.yml`, `assets/package.json`    |

Applies everywhere, even outside those paths:

- **Public API** (form options, configuration options, the constraint, the verifier, the JavaScript exports and
  events): a change updates `docs/` and gets a `CHANGELOG.md` entry under `## [X.Y.Z] - Unreleased` (see
  `documentation.md`).
- **`assets/dist/`, `public/cap.js` and `public/widget/` are built and committed**: run `pnpm build` in `assets/` and
  commit them with the source (see `javascript.md`).
- **Releases** follow the `silarhi-package-release` skill (see `releases.md`).
