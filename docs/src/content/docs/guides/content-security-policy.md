---
title: Content Security Policy
description: Run the Cap widget under a strict Content-Security-Policy with nonces.
sidebar:
    order: 6
---

The widget needs:

| Directive     | Sources                                                                                       |
| ------------- | --------------------------------------------------------------------------------------------- |
| `script-src`  | `'self'` (the script of the bundle and the widget, by default), a nonce, `'wasm-unsafe-eval'` |
| `worker-src`  | `blob:`: the solver runs in web workers                                                       |
| `connect-src` | `'self'` (the WebAssembly solvers, by default), and your Cap server (challenges)              |
| `style-src`   | a nonce, or `'unsafe-inline'`: the widget injects a `<style>` in its shadow root              |

Add the origin of `widget.script`, `widget.wasm_url` and `widget.hashwx_url` when they point to a CDN or to your Cap
server (see [self-hosting the widget](/guides/self-hosting/)). Browsers without `DecompressionStream` load a
decompression fallback from `https://cdn.jsdelivr.net` (`window.CAP_PAKO_URL`).

## Nonces

Pass the nonce of the request to the field, for instance the one of
[NelmioSecurityBundle](https://github.com/nelmio/NelmioSecurityBundle):

```twig
{{ form_row(form.captcha, { csp_nonce: csp_nonce('script') }) }}
```

or from the form type, with the same nonce, which NelmioSecurityBundle's CSP listener gives:

```php
// src/Form/ContactType.php
namespace App\Form;

use Nelmio\SecurityBundle\EventListener\ContentSecurityPolicyListener;
use Silarhi\CapBundle\Form\CapType;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;

final class ContactType extends AbstractType
{
    public function __construct(
        #[Autowire(service: 'nelmio_security.csp_listener')]
        private readonly ContentSecurityPolicyListener $cspListener,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // ...
            ->add('captcha', CapType::class, ['csp_nonce' => $this->cspListener->getNonce('script')]);
    }
}
```

With [Symfony Reprise](/guides/javascript/#symfony-reprise-vite-rsbuild), put the nonce on the tags it renders with
its `RenderAssetTagEvent`, and still pass it to `CapType` for the widget.

The nonce goes on the `<script>` of the bundle, and to `window.CAP_CSS_NONCE` and `window.CAP_SCRIPT_NONCE`, which the
widget puts on the `<style>` and the scripts it injects: the decompression fallback, and the script of the sandboxed
`srcdoc` iframe that runs Cap's [instrumentation challenges](https://trycap.dev/guide/instrumentation). With Turbo
Drive the policy of the first page stays in force for the whole visit, so the bundle keeps the nonce of the first page
it saw.
