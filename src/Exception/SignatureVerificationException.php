<?php

namespace Shiplico\Exception;

/**
 * The message does not come from Shiplico, or it is too old.
 */
final class SignatureVerificationException extends \RuntimeException implements ExceptionInterface
{
}
