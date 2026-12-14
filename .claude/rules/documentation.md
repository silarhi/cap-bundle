---
paths:
    - 'docs/src/**'
    - 'docs/astro.config.mjs'
    - 'README.md'
    - 'CHANGELOG.md'
---

# API Documentation

Update the documentation when adding or modifying public API: form options, configuration options, the
constraint, the verifier, the JavaScript exports and events (`cap:solving`, `cap:solved`, `cap:failed`).

1. **`docs/`** — the documentation site (cap-bundle.silarhi.dev). Keep `README.md` short.
2. **`CLAUDE.md`** — Repository Structure and the notes that apply to the whole bundle; a topic's architecture note goes in its rule file (`.claude/rules/`, see the Topic Rules table).
3. **PHPDoc blocks** — on interfaces and services.
4. **`CHANGELOG.md`** — an entry in the top section, titled with the next release (`## [X.Y.Z] - Unreleased`, link
   `[X.Y.Z]: …/compare/vA.B.C...vX.Y.Z`), [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) sections,
   **BC break:** prefix. Skip dependency bumps, CI and tooling changes.
