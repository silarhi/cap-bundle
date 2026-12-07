---
title: JSON endpoints and DTOs
description: Protect an API endpoint, a DTO or any object with the Cap constraint or the CapVerifierInterface service.
sidebar:
    order: 7
---

## The constraint

`#[Cap]` validates any property holding a token:

```php
// src/Dto/ContactRequest.php
namespace App\Dto;

use Silarhi\CapBundle\Validator\Cap;

final class ContactRequest
{
    public string $email;

    #[Cap]
    public ?string $capToken = null;
}
```

```php
// src/Controller/ContactController.php
namespace App\Controller;

use App\Dto\ContactRequest;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

final class ContactController extends AbstractController
{
    #[Route('/api/contact', methods: ['POST'])]
    public function contact(#[MapRequestPayload] ContactRequest $contactRequest): JsonResponse
    {
        // ... the token was redeemed: a refused one answers 422 before reaching this line

        return $this->json(['sent' => true]);
    }
}
```

`#[Cap(siteKey: 'signup')]` verifies the token with one of the
[other site keys](/getting-started/configuration/#several-site-keys). The
[constraint reference](/reference/constraint/) lists its options.

On the client, solve the challenge with Cap's [programmatic mode](https://trycap.dev/guide/programmatic) and send the
token with the payload:

```js
// assets/contact.js
const cap = new Cap({ apiEndpoint: 'https://cap.example.com/<site-key>/' })
const { token } = await cap.solve()
const email = document.querySelector('#contact-email').value

await fetch('/api/contact', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email, capToken: token }),
})
```

## The verifier

`CapVerifierInterface` redeems a token directly:

```php
// src/Controller/NewsletterController.php
namespace App\Controller;

use Silarhi\CapBundle\Verifier\CapVerifierInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/newsletter', methods: ['POST'])]
final readonly class NewsletterController
{
    public function __construct(
        private CapVerifierInterface $capVerifier,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        $result = $this->capVerifier->verify($request->getPayload()->getString('cap-token'));

        if (!$result->isSuccess()) {
            throw new AccessDeniedHttpException(sprintf('Cap: %s', $result->error));
        }

        // ...
    }
}
```

`verify()` never throws: a Cap server out of reach is a failed verification with the `connection-failed` error.
It sends the request with the [PSR-18 client](/getting-started/configuration/#the-http-client) of the
configuration. Unlike the constraint, it ignores `enabled: false`. The verifier of another site key is autowired by
its name: `CapVerifierInterface $signupCapVerifier`.

`$result->error` is Cap's reason (`Token expired`, `Token not found`…) or the bundle's (`connection-failed`…): the
[services reference](/reference/services/#verification-errors) lists them.
