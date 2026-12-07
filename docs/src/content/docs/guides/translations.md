---
title: Labels and languages
description: Translate the Cap widget and the validation messages of the Cap Bundle.
sidebar:
    order: 4
---

## The widget

Cap translates its own labels. The bundle passes the request locale as `data-cap-lang`, so the widget speaks the
language of the page. Override it per field:

```php
$builder->add('captcha', CapType::class, ['locale' => 'de']);
```

Or replace any label with the `i18n` option, keyed by the suffix of Cap's `data-cap-i18n-*` attributes:

```php
// src/Form/ContactType.php
namespace App\Form;

use Silarhi\CapBundle\Form\CapType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final class ContactType extends AbstractType
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // ...
            ->add('captcha', CapType::class, [
                'i18n' => [
                    'initial-state' => $this->translator->trans('cap.verify'),
                    'solved-label' => $this->translator->trans('cap.solved'),
                ],
            ]);
    }
}
```

The keys are `initial-state`, `verifying-label`, `solved-label`, `error-label`, `csp-error-label` (the error when the
Content Security Policy of the page blocks the challenge), `troubleshooting-label`, `wasm-disabled`, `verify-aria-label`,
`verifying-aria-label`, `verified-aria-label`, `error-aria-label`, `group-aria-label` and `required-label` (the browser
message of an unticked required widget).

## Validation messages

The two messages of the `Cap` constraint are translation keys of the `validators` domain, `cap.validation.missing`
and `cap.validation.invalid`, translated in English, French, German, Spanish, Italian, Dutch and Portuguese. They
need the translator (`framework.translator`, enabled by `symfony/translation`): without it, the key itself is shown.

Override them in your own `translations/validators.<locale>.yaml`:

```yaml
# translations/validators.fr.yaml
cap.validation.missing: 'Cochez la case « Je ne suis pas un robot ».'
cap.validation.invalid: 'Vérification impossible, réessayez.'
```

Or pass other messages to the constraint:

```php
// src/Form/ContactType.php
use Silarhi\CapBundle\Form\CapType;
use Silarhi\CapBundle\Validator\Cap;

// ...
$builder->add('captcha', CapType::class, [
    'constraints' => [new Cap(message: 'cap.failed', missingMessage: 'cap.missing')],
]);
```
