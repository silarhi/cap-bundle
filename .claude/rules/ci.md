---
paths:
    - '.github/**'
    - '.laminas-ci.json'
    - 'phpstan.neon'
    - 'phpunit.xml.dist'
    - 'tests/E2E/**'
    - 'assets/e2e/**'
    - 'assets/playwright.config.ts'
---

# CI/CD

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
