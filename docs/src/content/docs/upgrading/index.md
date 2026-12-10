---
title: Upgrading
description: What changes, and what to do, when you upgrade the Cap Bundle to a new major release.
sidebar:
    order: 1
---

Since 1.0, the bundle follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html): only a major release (2.0)
can break something, and `^1.0` takes every 1.x release. Before it, each 0.x minor release could: Composer treats `^0.5`
as `>=0.5.0 <0.6.0`, so upgrading from 0.5 to 0.6 meant changing the constraint in your `composer.json`:

```bash
composer require silarhi/cap-bundle:^1.0
```

From 0.x, upgrade one minor at a time, and read its section below. The [changelog](https://github.com/silarhi/cap-bundle/blob/main/CHANGELOG.md)
lists every change, fixes included.

## From 0.6 to 1.0

1.0 has the same API as 0.6: change the constraint to `^1.0`, nothing else.

## From 0.5 to 0.6

The bundle no longer requires `symfony/config`, `symfony/dependency-injection` and `symfony/http-kernel` (0.6), nor
`psr/log` (0.6.1). An application with a kernel has them all the same. An application
[without the bundle](/getting-started/installation/#without-the-bundle) that uses one of them in its own code must
require it now: `composer update` removes it once nothing else requires it.

```bash
composer require psr/log
```

A token that is not UTF-8, or that names another site key than the one of `verify_url`, is refused without calling
Cap since 0.6.2: `VerificationResult::$error` is `invalid-input-response` and the log is an `info`. Before, Cap
answered `Invalid site key or secret`, logged as an `error`. If an alert of yours matched that error for these
tokens, it no longer fires.

## From 0.4 to 0.5

Configuration errors are logged as `error`, no longer as `info`: a wrong `secret_key`, a secret made by an older Cap
release or Cap's rate limit now reach the handlers of your `error` level, and each of them rejects every submission.
Check your logs after upgrading: an error on the `cap` channel there means no visitor could submit a protected form.

```text
Cap server refused to verify the token: Invalid site key or secret. Check the secret key, and the site key of the endpoint.
```

The tokens visitors get wrong (`Token not found`, `Token expired`) stay `info`. The rest of 0.5 adds features
(several site keys, the floating mode, test tokens, the profiler panel) and needs no change.

## From 0.3 to 0.4

The bundle requires `php-http/discovery`, whose Composer plugin installs `symfony/http-client` and `nyholm/psr7` when
the application has no PSR-18 client or PSR-17 implementation. The `composer.json` of `symfony/skeleton` allows the
plugin already; otherwise, set `config.allow-plugins.php-http/discovery`:

- allow it (`true`), and it installs what is missing;
- or refuse it (`false`), and require a client and a PSR-17 implementation yourself, if the application has none:

```bash
composer require symfony/http-client nyholm/psr7
```

An application that brings its own (Guzzle…) keeps it.
