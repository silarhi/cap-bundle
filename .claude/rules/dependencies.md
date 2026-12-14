---
paths:
    - 'composer.json'
    - 'renovate.json'
    - 'assets/package.json'
    - 'assets/scripts/copy-widget.mjs'
    - 'public/widget/**'
    - '.github/workflows/widget.yml'
---

# Dependency Constraints

- **Integration libraries** (`symfony/*`, `twig/twig`) keep **wide version ranges** (`^6.4 || ^7.0 || ^8.0`) so the CI
  matrix tests from the lowest to the latest supported versions. Never bump their floors to the installed version.
- **QA tools** are bumped via `composer bump:tools`. Do not add `config.bump-after-update`.
- The bundle ships the widget: `cap-widget` and `@cap.js/wasm` (one Renovate group) are copied to `public/widget/`
  by `pnpm build`. On Renovate's branches, `.github/workflows/widget.yml` commits the rebuilt files with
  `GITHUB_TOKEN`, then dispatches the CI (the `pull_request` runs of that push wait for a manual approval), whose E2E
  job tests the new widget. The dispatched run skips the Laminas matrix, which aborts on `workflow_dispatch`. By hand:
  bump both, `pnpm build`, commit the result.
