<?php

declare(strict_types=1);

/*
 * This file is part of the Cap Bundle package.
 *
 * (c) SILARHI <dev@silarhi.fr>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Silarhi\CapBundle\Verifier;

use function count;
use function in_array;
use function is_array;
use function is_string;
use function json_decode;
use function json_encode;

use JsonException;
use Override;

use function parse_url;
use function preg_match;

use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Log\LoggerInterface;
use SensitiveParameter;

/**
 * Redeems tokens with any PSR-18 HTTP client: Symfony's psr18.http_client by default, Guzzle, Buzz...
 */
final readonly class CapVerifier implements CapVerifierInterface
{
    /** The errors of the Cap server about the token itself, which a visitor causes: the others are configuration errors. */
    private const TOKEN_ERRORS = ['Token not found', 'Token expired', 'Missing required parameters'];

    /**
     * @param string $verifyUrl the /siteverify URL of the site key, e.g. https://cap.example.com/<site-key>/siteverify
     */
    public function __construct(
        private string $verifyUrl,
        #[SensitiveParameter]
        private string $secretKey,
        private ClientInterface $httpClient,
        private RequestFactoryInterface $requestFactory,
        private StreamFactoryInterface $streamFactory,
        private ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * @param string      $endpoint  the API endpoint of the site key, e.g. https://cap.example.com/<site-key>/
     * @param string|null $verifyUrl the /siteverify URL, when the server reaches Cap at another address than the browser
     */
    public static function fromEndpoint(
        string $endpoint,
        #[SensitiveParameter]
        string $secretKey,
        ?string $verifyUrl,
        ClientInterface $httpClient,
        RequestFactoryInterface $requestFactory,
        StreamFactoryInterface $streamFactory,
        ?LoggerInterface $logger = null,
    ): self {
        return new self(
            $verifyUrl ?? rtrim($endpoint, '/') . '/siteverify',
            $secretKey,
            $httpClient,
            $requestFactory,
            $streamFactory,
            $logger,
        );
    }

    #[Override]
    public function verify(string $token): VerificationResult
    {
        if ('' === $token) {
            return VerificationResult::failure(VerificationResult::ERROR_MISSING_RESPONSE);
        }

        // Forged tokens (bots): Cap would answer "Invalid site key or secret" to another site key's, as to a wrong
        // secret, and JSON cannot carry what is not UTF-8
        if (!$this->isUtf8($token) || $this->isAnotherSiteKeys($token)) {
            $this->logger?->info('Cap token rejected: {error}.', ['error' => VerificationResult::ERROR_INVALID_TOKEN]);

            return VerificationResult::failure(VerificationResult::ERROR_INVALID_TOKEN);
        }

        $request = $this->requestFactory->createRequest('POST', $this->verifyUrl)
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('Accept', 'application/json')
            ->withBody($this->streamFactory->createStream(json_encode(
                ['secret' => $this->secretKey, 'response' => $token],
                \JSON_THROW_ON_ERROR,
            )));

        try {
            $response = $this->httpClient->sendRequest($request);
        } catch (ClientExceptionInterface $e) {
            $this->logger?->error('Cap server could not be reached to verify the token.', [
                'exception' => $e,
                'url' => $this->verifyUrl,
            ]);

            return VerificationResult::failure(VerificationResult::ERROR_CONNECTION_FAILED);
        }

        if ($response->getStatusCode() >= 500) {
            $this->logger?->error('Cap server answered {status} to the token verification.', [
                'status' => $response->getStatusCode(),
                'url' => $this->verifyUrl,
            ]);

            return VerificationResult::failure(VerificationResult::ERROR_BAD_RESPONSE);
        }

        // Cap answers 4xx with a JSON body for invalid tokens: PSR-18 clients return them as they are
        try {
            $data = json_decode((string) $response->getBody(), true, 512, \JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            return $this->invalidJson($response->getStatusCode(), $e);
        }

        if (!is_array($data)) {
            return $this->invalidJson($response->getStatusCode());
        }

        if (true === ($data['success'] ?? null)) {
            return VerificationResult::success();
        }

        $error = $data['error'] ?? null;
        $result = VerificationResult::failure(is_string($error) && '' !== $error ? $error : VerificationResult::ERROR_UNKNOWN);

        // A visitor's token is wrong: routine. Anything else (a wrong secret, an old one, the rate limit) rejects every
        // submission, and must not hide among them
        if (in_array($result->error, self::TOKEN_ERRORS, true)) {
            $this->logger?->info('Cap token rejected: {error}.', ['error' => $result->error]);
        } else {
            $this->logger?->error('Cap server refused to verify the token: {error}. Check the secret key, and the site key of the endpoint.', [
                'error' => $result->error,
                'status' => $response->getStatusCode(),
                'url' => $this->verifyUrl,
            ]);
        }

        return $result;
    }

    private function isUtf8(string $token): bool
    {
        return 1 === preg_match('//u', $token);
    }

    /**
     * Cap issues "<site key>:<id>:<hash>" tokens; a verify URL "…/<site key>/siteverify" names the site key it redeems.
     */
    private function isAnotherSiteKeys(string $token): bool
    {
        $path = parse_url($this->verifyUrl, \PHP_URL_PATH);
        if (!is_string($path) || 1 !== preg_match('#/([^/]+)/siteverify/?$#', $path, $matches)) {
            return false;
        }

        $parts = explode(':', $token);

        return 3 === count($parts) && $parts[0] !== $matches[1];
    }

    private function invalidJson(int $status, ?JsonException $exception = null): VerificationResult
    {
        $this->logger?->error('Cap server answered an invalid JSON to the token verification.', [
            'exception' => $exception,
            'status' => $status,
            'url' => $this->verifyUrl,
        ]);

        return VerificationResult::failure(VerificationResult::ERROR_INVALID_JSON);
    }
}
