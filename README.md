<p align="center">
    <picture>
        <source media="(prefers-color-scheme: dark)" srcset="https://img.shields.io/packagist/v/silarhi/cap-bundle?style=for-the-badge&label=stable&color=0d6efd&labelColor=1a1a2e">
        <img src="https://img.shields.io/packagist/v/silarhi/cap-bundle?style=for-the-badge&label=stable&color=0d6efd"
            alt="Latest Stable Version">
    </picture>
    <picture>
        <source media="(prefers-color-scheme: dark)" srcset="https://img.shields.io/packagist/dt/silarhi/cap-bundle?style=for-the-badge&color=198754&labelColor=1a1a2e">
        <img src="https://img.shields.io/packagist/dt/silarhi/cap-bundle?style=for-the-badge&color=198754" alt="Total Downloads">
    </picture>
    <picture>
        <source media="(prefers-color-scheme: dark)" srcset="https://img.shields.io/packagist/l/silarhi/cap-bundle?style=for-the-badge&color=6f42c1&labelColor=1a1a2e">
        <img src="https://img.shields.io/packagist/l/silarhi/cap-bundle?style=for-the-badge&color=6f42c1" alt="License">
    </picture>
    <picture>
        <source media="(prefers-color-scheme: dark)" srcset="https://img.shields.io/packagist/php-v/silarhi/cap-bundle?style=for-the-badge&color=777bb4&labelColor=1a1a2e">
        <img src="https://img.shields.io/packagist/php-v/silarhi/cap-bundle?style=for-the-badge&color=777bb4" alt="PHP Version">
    </picture>
    <picture>
        <source media="(prefers-color-scheme: dark)" srcset="https://img.shields.io/github/actions/workflow/status/silarhi/cap-bundle/continuous-integration.yml?style=for-the-badge&label=CI&color=20c997&labelColor=1a1a2e">
        <img src="https://img.shields.io/github/actions/workflow/status/silarhi/cap-bundle/continuous-integration.yml?style=for-the-badge&label=CI&color=20c997"
            alt="CI Status">
    </picture>
    <picture>
        <source media="(prefers-color-scheme: dark)" srcset="https://img.shields.io/endpoint?url=https%3A%2F%2Fraw.githubusercontent.com%2Fsilarhi%2Fcap-bundle%2Fbadges%2Fcoverage.json&style=for-the-badge&labelColor=1a1a2e">
        <img src="https://img.shields.io/endpoint?url=https%3A%2F%2Fraw.githubusercontent.com%2Fsilarhi%2Fcap-bundle%2Fbadges%2Fcoverage.json&style=for-the-badge" alt="Coverage">
    </picture>
    <picture>
        <source media="(prefers-color-scheme: dark)" srcset="https://img.shields.io/endpoint?url=https%3A%2F%2Fraw.githubusercontent.com%2Fsilarhi%2Fcap-bundle%2Fbadges%2Fcoverage-js.json&style=for-the-badge&labelColor=1a1a2e">
        <img src="https://img.shields.io/endpoint?url=https%3A%2F%2Fraw.githubusercontent.com%2Fsilarhi%2Fcap-bundle%2Fbadges%2Fcoverage-js.json&style=for-the-badge" alt="JavaScript coverage">
    </picture>
</p>

<h1 align="center">Cap Bundle</h1>

<p align="center">
    <strong><a href="https://trycap.dev">Cap CAPTCHA</a> (trycap.dev), the self-hosted proof-of-work CAPTCHA, in your Symfony forms.</strong><br>
    A form type, a validator constraint and a widget that keeps working across Turbo visits — the
    <a href="https://github.com/karser/KarserRecaptcha3Bundle">KarserRecaptcha3Bundle</a> way, without Google.
</p>

<p align="center">
    📖 <a href="https://cap-bundle.silarhi.dev"><strong>Documentation</strong></a>
</p>

---

## Features

- **One form field**: `CapType` renders the widget and validates the token on submit, with the `Cap` constraint
- **Checkbox, floating or invisible**: Cap's widget, the widget next to the submit button once the form is submitted,
  or nothing at all: the challenge is solved while the visitor fills the form
- **Several site keys**: a light challenge for the newsletter, a harder one for signing up
- **SPA ready**: a framework-agnostic core for any SPA, the back-forward cache and forms you submit with `fetch()`,
  plus opt-in adapters for Turbo Drive and Live Components
- **Stimulus or not**: a controller StimulusBundle or Symfony Reprise registers for you, or a script the form renders, with no build step
- **Self-hosted end to end**: your Cap server, and the widget script and its WebAssembly solver from your domain if you like
- **Fails closed**: a Cap server out of reach rejects the submission, and the error stays on the field
- **Any payload**: the `#[Cap]` constraint and the `CapVerifierInterface` service protect JSON endpoints too
- **Testable**: test tokens that skip the Cap server, and an opt-in profiler panel

## Requirements

- PHP 8.2+
- Symfony 6.4, 7.x or 8.x (`symfony/form`, `symfony/validator`): the bundle class is optional, see
  [Without the bundle](#without-the-bundle)
- A PSR-18 HTTP client and a PSR-17 implementation: Composer installs `symfony/http-client` and `nyholm/psr7` when
  the application has none (`php-http/discovery`), or set your own client
- A [capd](https://trycap.dev/guide/capd/) server (Cap Standalone), and a site key created in its dashboard

## Installation

```bash
composer require silarhi/cap-bundle
```

```dotenv
# .env
CAP_ENDPOINT=https://cap.example.com/<site-key>/
CAP_SECRET_KEY=<the secret key of the site key>
```

```yaml
# config/packages/cap.yaml
when@test:
    cap:
        enabled: false
```

### Without the bundle

The bundle class is optional: an application without the framework, `symfony/dependency-injection` or
`symfony/http-kernel` builds the verifier, the validator and the form type by hand. Pass the widget paths the bundle
sets by default, or the widget never loads:

```php
use Silarhi\CapBundle\Form\CapType;
use Silarhi\CapBundle\Validator\CapValidator;
use Silarhi\CapBundle\Verifier\CapVerifier;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpClient\Psr18Client;
use Symfony\Component\Validator\ConstraintValidatorFactory;
use Symfony\Component\Validator\Validation;

$httpClient = new Psr18Client(); // any PSR-18 client, with PSR-17 request and stream factories
$verifier = CapVerifier::fromEndpoint($endpoint, $secretKey, null, $httpClient, $httpClient, $httpClient, $logger);

$validator = Validation::createValidatorBuilder()
    ->setConstraintValidatorFactory(new ConstraintValidatorFactory([CapValidator::class => new CapValidator($verifier)]))
    ->setTranslator($translator) // the messages are keys of vendor/silarhi/cap-bundle/translations/validators.*.xlf
    ->setTranslationDomain('validators')
    ->getValidator();

$formFactory = Forms::createFormFactoryBuilder()
    ->addExtension(new ValidatorExtension($validator))
    ->addType(new CapType(
        $endpoint,
        widgetScript: CapType::WIDGET_SCRIPT_PATH,
        wasmUrl: CapType::WASM_PATH,
        hashwxUrl: CapType::HASHWX_PATH,
    ))
    ->getFormFactory();
```

Then add `vendor/silarhi/cap-bundle/templates` to the Twig loader as the `SilarhiCap` namespace,
`@SilarhiCap/form/cap_widget.html.twig` to the form themes, and copy `vendor/silarhi/cap-bundle/public/` to
`public/bundles/silarhicap/`. The [installation guide](https://cap-bundle.silarhi.dev/getting-started/installation/#without-the-bundle)
wires Twig and the other site keys.

## Quick start

```php
use Silarhi\CapBundle\Form\CapType;

$builder
    ->add('message', TextareaType::class)
    ->add('captcha', CapType::class);
```

`{{ form(form) }}` renders the widget and its script. On submit, the token is redeemed against your Cap server: a
missing or rejected one is a form error on the field.

## Documentation

Everything else is on **[cap-bundle.silarhi.dev](https://cap-bundle.silarhi.dev)**:

- [Installation](https://cap-bundle.silarhi.dev/getting-started/installation/) and [configuration reference](https://cap-bundle.silarhi.dev/getting-started/configuration/)
- The form type: [checkbox, floating and invisible modes](https://cap-bundle.silarhi.dev/guides/form-type/), [labels and languages](https://cap-bundle.silarhi.dev/guides/translations/)
- JavaScript: [without a build step, with Stimulus, Symfony Reprise or your bundler](https://cap-bundle.silarhi.dev/guides/javascript/), [Turbo, Live Components and SPAs](https://cap-bundle.silarhi.dev/guides/turbo/)
- [Self-hosting the widget](https://cap-bundle.silarhi.dev/guides/self-hosting/), [Content Security Policy](https://cap-bundle.silarhi.dev/guides/content-security-policy/)
- [Migrating from reCAPTCHA](https://cap-bundle.silarhi.dev/guides/migrating-from-recaptcha/) (KarserRecaptcha3Bundle)
- [JSON endpoints and DTOs](https://cap-bundle.silarhi.dev/guides/api/), [testing](https://cap-bundle.silarhi.dev/guides/testing/)

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Release notes are in [CHANGELOG.md](CHANGELOG.md).

## License

Released under the [MIT License](LICENSE).
