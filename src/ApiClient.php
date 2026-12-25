<?php

namespace Shiplico;

use Http\Discovery\Psr18Client;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\ResponseInterface;
use Shiplico\Exception\ApiConnectionException;
use Shiplico\Exception\ApiErrorException;

/**
 * Sends the calls, and tries again when a second call is safe.
 *
 * @internal
 */
final class ApiClient
{
    /** A web page cannot wait longer than this for the API. */
    private const MAX_DELAY = 10;

    private readonly Psr18Client $http;

    /**
     * @param \Closure(float): void $sleep
     */
    public function __construct(
        #[\SensitiveParameter]
        private readonly string $apiKey,
        private readonly string $baseUrl,
        private readonly ?string $locale,
        private readonly int $maxRetries,
        ?ClientInterface $http,
        private readonly \Closure $sleep,
    ) {
        $this->http = new Psr18Client($http);
    }

    /**
     * @param array<string, mixed>|null $body
     *
     * @return array<string, mixed>
     */
    public function request(string $method, string $path, ?array $body = null): array
    {
        $request = $this->http->createRequest($method, rtrim($this->baseUrl, '/').$path)
            ->withHeader('Accept', 'application/ld+json')
            ->withHeader('Authorization', 'Bearer '.$this->apiKey)
            ->withHeader('User-Agent', 'shiplico-sdk-php/'.ShiplicoClient::VERSION);
        if (null !== $this->locale) {
            $request = $request->withHeader('Accept-Language', $this->locale);
        }
        if (null !== $body) {
            $request = $request->withHeader('Content-Type', 'application/ld+json')
                ->withBody($this->http->createStream(json_encode($body, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE)));
        }

        for ($attempt = 0;; ++$attempt) {
            $response = null;
            try {
                $response = $this->http->sendRequest($request);
                $content = (string) $response->getBody();
                if ($response->getStatusCode() < 300) {
                    return '' === $content ? [] : json_decode($content, true, flags: \JSON_THROW_ON_ERROR);
                }
                $error = ApiErrorException::fromResponse($response->getStatusCode(), $content, self::retryAfter($response));
            } catch (ClientExceptionInterface $failure) {
                $error = new ApiConnectionException('The API cannot be reached: '.$failure->getMessage(), previous: $failure);
            }

            $delay = $attempt < $this->maxRetries ? $this->delay($method, $response, $attempt) : null;
            if (null === $delay) {
                throw $error;
            }
            ($this->sleep)($delay);
        }
    }

    /**
     * @template T of object
     *
     * @param array<string, mixed>              $query
     * @param \Closure(array<string, mixed>): T $map
     *
     * @return Page<T>
     */
    public function page(string $path, array $query, \Closure $map): Page
    {
        $query = array_filter($query, static fn (mixed $value) => null !== $value);
        $answer = $this->request('GET', $query ? $path.'?'.http_build_query($query, encoding_type: \PHP_QUERY_RFC3986) : $path);
        $next = $answer['view']['next'] ?? null;

        return new Page(array_values(array_map($map, $answer['member'])), $answer['totalItems'], null === $next ? null : fn () => $this->page($next, [], $map));
    }

    /**
     * The API links its resources by their address, such as "/orders/1001".
     */
    public static function identifier(string $path): string
    {
        return rawurldecode(substr($path, (int) strrpos($path, '/') + 1));
    }

    /**
     * The seconds to wait before another attempt, or null when it is useless or not safe.
     */
    private function delay(string $method, ?ResponseInterface $response, int $attempt): ?float
    {
        $status = $response?->getStatusCode();
        if (429 === $status) {
            $delay = self::retryAfter($response) ?? 1;

            return $delay <= self::MAX_DELAY ? $delay : null;
        }

        // A creation can succeed without an answer, so a second one would make a duplicate.
        $isSafe = 'POST' !== $method && (null === $status || $status >= 500);

        return $isSafe ? 0.5 * 2 ** $attempt : null;
    }

    private static function retryAfter(ResponseInterface $response): ?int
    {
        $value = $response->getHeaderLine('Retry-After');

        return ctype_digit($value) ? (int) $value : null;
    }
}
