<?php

namespace Shiplico\Exception;

/**
 * The shop made too many calls. Wait for the number of seconds given by $retryAfter.
 */
final class RateLimitException extends ApiErrorException
{
}
