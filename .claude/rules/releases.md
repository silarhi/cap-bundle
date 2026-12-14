---
paths:
    - 'CHANGELOG.md'
    - '.github/workflows/publish.yml'
    - 'assets/package.json'
---

# Releases

Lightweight tag `vX.Y.Z` on `origin/main` once CI is green, with a GitHub release whose notes follow the
`CHANGELOG.md` entry. Packagist updates from the GitHub hook. The JavaScript ships with the Composer package, and
`.github/workflows/publish.yml` publishes `@silarhi/cap-bundle` to npm when the GitHub release is published (the tag
sets its version).
