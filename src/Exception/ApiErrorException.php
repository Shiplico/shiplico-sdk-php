<?php

namespace Shiplico\Exception;

/**
 * The API refused the call.
 */
class ApiErrorException extends \RuntimeException implements ExceptionInterface
{
    /**
     * @param list<array{propertyPath: string, message: string}> $violations the fields to correct
     * @param int|null                                           $retryAfter the seconds to wait before the next call
     */
    final public function __construct(
        string $message,
        public readonly int $status,
        public readonly array $violations = [],
        public readonly ?int $retryAfter = null,
    ) {
        parent::__construct($message, $status);
    }

    /**
     * @internal
     */
    public static function fromResponse(int $status, string $body, ?int $retryAfter): self
    {
        $class = match ($status) {
            400, 406, 415, 422 => InvalidRequestException::class,
            401 => AuthenticationException::class,
            403 => PermissionException::class,
            404 => NotFoundException::class,
            409 => ConflictException::class,
            429 => RateLimitException::class,
            default => self::class,
        };
        // The answer to a wrong key is a text, and a proxy answers with HTML.
        $error = json_decode($body, true);
        $error = \is_array($error) ? $error : [];

        return new $class(
            (string) ($error['detail'] ?? \sprintf('The API answered with the status %d.', $status)),
            $status,
            array_values(array_map(
                static fn (array $violation) => ['propertyPath' => (string) ($violation['propertyPath'] ?? ''), 'message' => (string) ($violation['message'] ?? '')],
                $error['violations'] ?? [],
            )),
            $retryAfter,
        );
    }
}
