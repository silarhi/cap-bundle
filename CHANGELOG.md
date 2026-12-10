# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-10

### Changed

- First stable release, with the same API as 0.6.2: from 1.0 on, the Composer and the npm package follow
  [Semantic Versioning](https://semver.org/spec/v2.0.0.html), so a BC break waits for the next major release and a
  minor release only adds features.

## [0.6.2] - 2026-12-02

### Fixed

- A token that is not UTF-8 no longer throws a `JsonException` (a 500): `CapVerifier` refuses it with the new
  `invalid-input-response` error, without asking Cap.
- A token of another site key is refused the same way, logged as `info`: Cap answered it "Invalid site key or secret",
  as to a wrong secret, which the verifier logged as a configuration `error`.
- Symfony 8.2: AssetMapper serves the Stimulus controller again. The bundle looked for AssetMapper in FrameworkBundle,
  which moved it to `AssetMapperBundle`.

## [0.6.1] - 2026-11-27

### Changed

- `psr/log` is no longer required: `CapVerifier` only takes an optional logger, and an application passing one already
  has the package.

## [0.6.0] - 2026-11-27

### Changed

- `symfony/config`, `symfony/dependency-injection` and `symfony/http-kernel` are no longer required: only the bundle
  class uses them (and the profiler panel, which only a kernel loads), and a kernel always has them (`conflict` keeps
  them at 6.4+). An application without a kernel builds `CapVerifier`, `CapValidator` and `CapType` by hand, see
  [Without the bundle](README.md#without-the-bundle). `psr/container`, `psr/log`, `symfony/http-foundation`,
  `symfony/options-resolver` and `symfony/service-contracts`, which the code uses, are required explicitly instead.

## [0.5.0] - 2026-11-26

### Added

- Several site keys: `cap.site_keys` names the others (`endpoint`, `secret_key`, `verify_url` each), the `site_key`
  option of `CapType` and `#[Cap(siteKey: '...')]` pick one. Each has its verifier, autowired as
  `CapVerifierInterface $<name>CapVerifier`.
- `CapMode::Floating`: the widget stays hidden until the form is submitted, then shows up next to the submit button
  (`floating_position`, `floating_offset`) and solves.
- The `haptics` option of `CapType`: `false` turns off the vibrations of the widget on mobile.
- `cap.test_tokens`, for the test environment: the tokens every site key accepts without calling the Cap server, and
  `TestCapVerifier` for unit tests.
- A Cap panel in the Symfony profiler, opt-in (`cap.profiler: true`): the tokens verified during the request, the
  answer of the Cap server and its duration, also in the Performance panel.
- `event.detail` on `cap:solving` and `cap:solved` (`{ fields }`) and on `cap:failed` (`{ fields, error }`, Cap's
  message), and a `cap:progress` event (`{ field, progress }`) for every mode, invisible included. Their types are
  exported: `CapSolveDetail`, `CapFailedDetail`, `CapProgressDetail`, `CapField`.

### Changed

- A configuration error (a wrong secret key, an endpoint of another site key, an old secret, Cap's rate limit) is
  logged as an `error`, no longer as an `info` among the tokens visitors got wrong.

## [0.4.0] - 2026-10-29

### Changed

- `composer require silarhi/cap-bundle` installs `symfony/http-client` and `nyholm/psr7` when the application has no
  PSR-18 client or PSR-17 implementation: the bundle requires `php-http/discovery`, whose Composer plugin installs
  them for the `psr/http-client-implementation` and `psr/http-factory-implementation` packages it now requires too. An
  application bringing its own (Guzzle...) keeps it. Without a PSR-17 implementation, Symfony's `psr18.http_client`
  threw on the first submitted form.

## [0.3.0] - 2026-10-29

### Changed

- `symfony/http-client` is no longer required, only suggested: an application using its own PSR-18 client
  (`http_client`) does not install it any more. Applications relying on the default `psr18.http_client` must require
  it themselves (`composer require symfony/http-client`) if nothing else does; the bundle says so when it is missing.

## [0.2.0] - 2026-10-29

### Added

- `connect(element)`, for the applications that react to the elements showing up without Stimulus (a listener
  library, htmx...): what the Stimulus controller does, the submit handling, the adapters of `cap.adapters`, the widget
  settings and the widget script, in one idempotent call.
- The Live Components adapter (`adapters: [live]`, or `installLive()` from `@silarhi/cap-bundle/live`): it keeps the
  challenge out of Live Component re-renders and sends its token with the action only. `ComponentWithFormTrait`
  validates the form on every re-render, which would redeem the token.

### Fixed

- `CapValidator` is reset between the requests of long-running workers (FrankenPHP, RoadRunner).

## [0.1.0] - 2026-10-29

### Added

- `CapType`, a form field rendering the [Cap](https://trycap.dev) widget (`CapMode::Checkbox`) or a hidden input solved
  with Cap's programmatic mode (`CapMode::Invisible`), and validating the token on submit. Options: `locale`,
  `worker_count`, `troubleshooting_url`, `i18n`, `csp_nonce`.
- The `Cap` constraint and `CapVerifierInterface`, which redeem a token against the `/siteverify` endpoint of the Cap
  server, for JSON endpoints and DTOs. A Cap server out of reach rejects the token.
- Any PSR-18 HTTP client and PSR-17 factories (`http_client`, `request_factory`, `stream_factory`), Symfony's
  `psr18.http_client` by default.
- The submit handling, delegated to the document: an unsolved challenge is solved before the form is submitted, the
  invisible one as soon as the visitor focuses the form. Tokens are forgotten when the back-forward cache restores a
  page.
- Opt-in JavaScript adapters (`adapters: [turbo]`, or `installTurbo()` from `@silarhi/cap-bundle/turbo`): the Turbo
  one forgets the tokens of a Turbo submission and before Turbo caches the page.
- Two ways to load it: a script the form renders (`/bundles/silarhicap/cap.js`, no build step), or the
  `silarhi--cap-bundle--cap` Stimulus controller StimulusBundle registers, which lazy-loads the widget.
- The `CAP_ENDPOINT` and `CAP_SECRET_KEY` env vars as the default `endpoint` and `secret_key`: installing the bundle
  needs no configuration file.
- The Cap widget and its WebAssembly solvers, served from `/bundles/silarhicap/widget/`: no CDN by default, and no
  `cap-widget` package to install. `widget.script`, `widget.wasm_url` and `widget.hashwx_url` point them elsewhere.
- Validation messages as translation keys of the `validators` domain (`cap.validation.missing`,
  `cap.validation.invalid`), translated in English, French, German, Spanish, Italian, Dutch and Portuguese.

[1.0.0]: https://github.com/silarhi/cap-bundle/compare/v0.6.2...v1.0.0
[0.6.2]: https://github.com/silarhi/cap-bundle/compare/v0.6.1...v0.6.2
[0.6.1]: https://github.com/silarhi/cap-bundle/compare/v0.6.0...v0.6.1
[0.6.0]: https://github.com/silarhi/cap-bundle/compare/v0.5.0...v0.6.0
[0.5.0]: https://github.com/silarhi/cap-bundle/compare/v0.4.0...v0.5.0
[0.4.0]: https://github.com/silarhi/cap-bundle/compare/v0.3.0...v0.4.0
[0.3.0]: https://github.com/silarhi/cap-bundle/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/silarhi/cap-bundle/releases/tag/v0.2.0
[0.1.0]: https://github.com/silarhi/cap-bundle/releases/tag/v0.1.0
