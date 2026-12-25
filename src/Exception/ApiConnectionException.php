<?php

namespace Shiplico\Exception;

/**
 * The API did not answer. For a call that writes, the API may have done the work.
 */
final class ApiConnectionException extends \RuntimeException implements ExceptionInterface
{
}
