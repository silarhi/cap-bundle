---
title: The form type
description: CapType in checkbox, floating or invisible mode, its options and how its errors are rendered.
sidebar:
    order: 1
---

## Checkbox mode

The default. `CapType` renders Cap's widget: a checkbox reading _“Verify you're human”_. Cap starts solving in the
background as soon as the visitor moves the mouse or presses a key, so ticking it is usually instant.

```php
$builder->add('captcha', CapType::class);
```

```html
<cap-widget
    id="contact_captcha"
    data-cap-hidden-field-name="contact[captcha]"
    required
    data-controller="silarhi--cap-bundle--cap"
    data-silarhi-cap="checkbox"
    data-cap-api-endpoint="https://cap.example.com/site-key/"
    data-cap-lang="en"
></cap-widget>
<script type="module" src="/bundles/silarhicap/cap.js"></script>
```

The widget creates the hidden `contact[captcha]` input itself and fills it once solved: the token is submitted with the
other fields. While the field is `required` (the default), the browser refuses to submit an unticked widget and shows
_“Please verify you're human”_. With `'required' => false`, or in a `novalidate` form, the bundle solves it on submit
instead.

## Floating mode

:::note[Added in 0.5]
`CapMode::Floating`, with the `floating_position` and `floating_offset` options.
:::

The widget stays hidden until the visitor submits the form: it shows up next to the submit button, solves, shows its
checkmark for half a second, then the form is submitted. A middle ground between a checkbox on every form and no UI
at all.

```php
// src/Form/ContactType.php
use Silarhi\CapBundle\Form\CapMode;
use Silarhi\CapBundle\Form\CapType;

// ...
$builder->add('captcha', CapType::class, [
    'mode' => CapMode::Floating,
    'floating_position' => 'bottom', // below the button; 'top' by default
]);
```

```html
<div data-silarhi-cap-floating hidden>
    <cap-widget data-silarhi-cap="floating" data-cap-hidden-field-name="contact[captcha]" ...></cap-widget>
</div>
```

The wrapper hides the widget, as `<cap-widget>` sets its own `display`. The bundle places it with
`position: absolute` through the CSSOM, which a strict Content Security Policy allows, above the button that submitted
the form (or the first submit button of the form). A failed challenge stays on the page, with its error. Style the
wrapper to add a shadow, for instance:

```css
/* assets/styles/app.css */
[data-silarhi-cap-floating] {
    box-shadow: 0 6px 24px rgb(0 0 0 / 5%);
    border-radius: 14px;
}
```

Like the invisible mode, it needs the JavaScript of the bundle, and the field is never `required`: the browser would
not submit a form whose required control it cannot show.

## Invisible mode

Nothing to see or click: the challenge is solved with Cap's [programmatic mode](https://trycap.dev/guide/programmatic)
when the visitor focuses a field of the form, and on submit if they were faster.

```php
// src/Form/ContactType.php
use Silarhi\CapBundle\Form\CapMode;
use Silarhi\CapBundle\Form\CapType;

// ...
$builder->add('captcha', CapType::class, [
    'mode' => CapMode::Invisible,
]);
```

The option also takes the enum's value, `'invisible'`, for the places a PHP enum cannot reach (a form type option
read from a configuration file, for instance).

```html
<input
    type="hidden"
    id="contact_captcha"
    name="contact[captcha]"
    data-silarhi-cap="invisible"
    data-cap-api-endpoint="https://cap.example.com/site-key/"
    ...
/>
```

Submitting waits for the challenge: the form gets `aria-busy="true"` meanwhile, and the
[`cap:solving` and `cap:solved` events](/guides/javascript/#events) let you show a spinner. Solving takes from a few
hundred milliseconds to a few seconds, depending on the difficulty of the site key and the device.

Invisible mode needs the JavaScript of the bundle, the checkbox mode only needs the widget.

## Options

The [`CapType` reference](/reference/form-type/#options) lists every option. `mapped` and `label` are `false` by
default: the field never touches your entity or DTO, and the widget carries its own label.

To change the messages, replace `constraints`. On a field that sets `site_key`, pass that `siteKey` to your `Cap`
constraint too, otherwise the token is verified with the default site key:

```php
// src/Form/SignupType.php
use Silarhi\CapBundle\Form\CapType;
use Silarhi\CapBundle\Validator\Cap;

// ...
$builder->add('captcha', CapType::class, [
    'site_key' => 'signup',
    'constraints' => [new Cap(siteKey: 'signup', message: 'signup.captcha_failed')],
]);
```

## Errors

Errors stay on the field (`error_bubbling` is `false`): `form_row(form.captcha)` renders them under the widget. A
missing token fails with _“Please verify you are human.”_, a token Cap rejected, or a Cap server out of reach, with
_“The human verification failed, please try again.”_ The [constraint reference](/reference/constraint/#error-codes)
lists the codes and the reasons `{{ error }}` takes in a custom message.

A token is single-use. When the form comes back with an error (any field), the widget renders again and the visitor
solves a new challenge.

## Several CAPTCHAs on a page

A contact form and a newsletter form on the same page can each have their `CapType`. Every challenge has its own
token: submitting one form solves and redeems only its own challenges, and the script of the bundle loads once
whatever the number of forms.

Two things to keep in mind:

- give the forms different names (`createNamed('newsletter', NewsletterType::class)`) when the same form type appears
  twice, otherwise both fields get the same `id`;
- each checkbox widget starts solving in the background as soon as the visitor interacts with the page, so several
  of them compute several challenges. The invisible mode only solves the challenge of the form the visitor focuses:
  prefer it for the secondary forms of a page (newsletter, search).

## Styling

Cap's widget is styled with CSS variables:

```css
/* assets/styles/app.css */
cap-widget {
    --cap-background: var(--bs-body-bg);
    --cap-border-color: var(--bs-border-color);
    --cap-color: var(--bs-body-color);
    --cap-widget-width: 100%;
}
```

The full list is in [Cap's documentation](https://trycap.dev/guide/widget#styling).
