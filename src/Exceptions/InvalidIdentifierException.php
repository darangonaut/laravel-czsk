<?php

declare(strict_types=1);

namespace Markuska\Czsk\Exceptions;

class InvalidIdentifierException extends CzskException
{
    public static function for(string $type, string $value): self
    {
        return new self(sprintf('Neplatné %s: "%s".', $type, $value));
    }
}
