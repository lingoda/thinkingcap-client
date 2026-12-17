<?php

declare(strict_types=1);

namespace Lingoda\ThinkingcapBundle\Exception;

use Throwable;
use UnexpectedValueException;

/**
 * Thrown when a call failed, or when the XML that Thinkingcap sends inside a text field does not have the known structure.
 */
final class UnreadableResponseException extends UnexpectedValueException
{
    public static function create(string $operation, string $reason, ?Throwable $previous = null): self
    {
        return new self(sprintf('Cannot read the Thinkingcap response of %s: %s', $operation, $reason), 0, $previous);
    }
}
