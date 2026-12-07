---
title: Configuration
description: 'Configure the Cap Bundle: the server-side URL, several site keys, the HTTP client, logs and the profiler.'
sidebar:
    order: 2
---

The bundle needs no configuration file: it reads the URL of your Cap server and its secret key from the
`CAP_ENDPOINT` and `CAP_SECRET_KEY` env vars (see [installation](/getting-started/installation/#configuration)). This
page covers the settings you are most likely to change. The [configuration reference](/reference/configuration/)
lists every option, with its type and default.

The trailing slash of `endpoint` is optional.

## The server-side URL

The server redeems tokens at `verify_url`, `<endpoint>siteverify` by default. Set it when your application reaches
Cap through another address than the browser, a Docker network for instance:

```yaml
# config/packages/cap.yaml
cap:
    endpoint: 'https://cap.example.com/%env(CAP_SITE_KEY)%/'
    verify_url: 'http://cap:3000/%env(CAP_SITE_KEY)%/siteverify'
```

## Several site keys

:::note[Added in 0.5]
Before 0.5, the bundle handled one site key: `endpoint` and `secret_key`.
:::

Each site key of Cap has its own difficulty: a light one for a newsletter, a harder one for signing up. `endpoint` and
`secret_key` are the default site key; name the others under `site_keys`:

```yaml
# config/packages/cap.yaml
cap:
    endpoint: '%env(CAP_ENDPOINT)%'
    secret_key: '%env(CAP_SECRET_KEY)%'
    site_keys:
        signup:
            endpoint: '%env(CAP_SIGNUP_ENDPOINT)%'
            secret_key: '%env(CAP_SIGNUP_SECRET_KEY)%'
            # verify_url: 'http://cap:3000/%env(CAP_SIGNUP_SITE_KEY)%/siteverify'
```

`default` names the site key of `endpoint` and `secret_key`: it cannot be used under `site_keys`.

The [`site_key` option](/reference/form-type/#options) of `CapType` picks one, and verifies the token with its secret:

```php
$builder->add('captcha', CapType::class, ['site_key' => 'signup']);
```

So does the constraint, `#[Cap(siteKey: 'signup')]`. Each site key also has its own verifier, autowired by the name of
the argument, `$<name>CapVerifier`:

```php
// src/Security/SignupGuard.php
namespace App\Security;

use Silarhi\CapBundle\Verifier\CapVerifierInterface;

final readonly class SignupGuard
{
    public function __construct(
        private CapVerifierInterface $signupCapVerifier,
    ) {
    }

    public function isHuman(string $capToken): bool
    {
        return $this->signupCapVerifier->verify($capToken)->isSuccess();
    }
}
```

With another argument name, use `#[Target('signup.cap_verifier')]`. The [services reference](/reference/services/)
lists the service IDs.

## The HTTP client

The token is redeemed with a [PSR-18](https://www.php-fig.org/psr/psr-18/) HTTP client: Symfony's
`psr18.http_client` by default, which FrameworkBundle registers once `symfony/http-client` is installed. It needs a
PSR-17 implementation such as `nyholm/psr7`: `php-http/discovery`, which the bundle requires, installs both when the
application has neither. Set `http_client`, `request_factory` and `stream_factory` to your own service IDs to use
another client. Guzzle, for instance (both classes registered as services):

```yaml
# config/packages/cap.yaml
cap:
    http_client: 'GuzzleHttp\Client'
    request_factory: 'GuzzleHttp\Psr7\HttpFactory'
    stream_factory: 'GuzzleHttp\Psr7\HttpFactory'
```

### Timeouts and proxies

Wrap a [scoped client](https://symfony.com/doc/current/http_client.html#scoping-client) in a `Psr18Client`:

```yaml
# config/packages/cap.yaml
framework:
    http_client:
        scoped_clients:
            cap.client:
                base_uri: 'https://cap.example.com'
                timeout: 3

services:
    cap.psr18_client:
        class: Symfony\Component\HttpClient\Psr18Client
        arguments: ['@cap.client']

cap:
    http_client: 'cap.psr18_client'
```

A Cap server out of reach, answering a 5xx or something else than JSON rejects the submission (the bundle fails
closed) and logs an error on the `cap` channel.

## Logs

The bundle logs on the `cap` channel. A token the visitor got wrong (`Token not found`, `Token expired`, a malformed
token, a token of another site key) is an `info`. Anything else rejects every submission, and is an `error`: a
`secret_key` that is not the one of the site key of `endpoint`, a secret made by an older Cap release, Cap's rate
limit, a Cap server out of reach. The [services reference](/reference/services/#logs) lists the messages.

:::note[Changed in 0.5]
Before 0.5, every answer of the Cap server refusing a token was logged as an `info`, configuration errors included.
:::

:::note[Changed in 0.6.2]
A token of another site key than the one of `verify_url` is refused without calling Cap, as an `info`
(`invalid-input-response`). Before 0.6.2, Cap answered it `Invalid site key or secret`, logged as an `error`.
:::

## The profiler

:::note[Added in 0.5]
The `profiler` option and the Cap panel of the profiler.
:::

```yaml
# config/packages/cap.yaml
when@dev:
    cap:
        profiler: true
```

adds a Cap panel to the Symfony profiler: the tokens verified during the request with their site key, the answer of
the Cap server and how long it took, and the site keys of the configuration. The verifications also show up in the
Performance panel, under `cap.verify`. It needs `symfony/web-profiler-bundle`.

## The widget

The bundle serves the widget and its solvers from your domain; `widget.script`, `widget.wasm_url` and
`widget.hashwx_url` point them elsewhere: see [self-hosting the widget](/guides/self-hosting/). `render_scripts` is
covered in [JavaScript](/guides/javascript/).
