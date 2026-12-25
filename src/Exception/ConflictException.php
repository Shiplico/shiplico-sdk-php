<?php

namespace Shiplico\Exception;

/**
 * The order is in a batch, has a label or is excluded, or the shop has too many webhook addresses.
 */
final class ConflictException extends ApiErrorException
{
}
