<?php

declare(strict_types=1);

namespace Markuska\Czsk\Exceptions;

class LookupException extends CzskException
{
    public static function notFound(string $ico): self
    {
        return new self(sprintf('Subjekt s IČO "%s" sa nenašiel.', $ico));
    }

    public static function unavailable(string $service, string $reason = ''): self
    {
        $msg = sprintf('Služba "%s" je nedostupná.', $service);

        return new self($reason !== '' ? $msg.' '.$reason : $msg);
    }

    public static function notConfigured(string $service): self
    {
        return new self(sprintf('Služba "%s" nie je nakonfigurovaná (chýba API kľúč).', $service));
    }
}
