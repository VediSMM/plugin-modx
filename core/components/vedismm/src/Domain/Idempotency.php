<?php

declare(strict_types=1);

namespace VediSMM\MODX\Domain;

final class Idempotency
{
    public static function forAction(string $installId, string $sourceClass, int|string $resourceId, int|string $version, string $action): string
    {
        $parts = array_map(
            static fn (int|string $part): string => preg_replace('/[^A-Za-z0-9._:-]/', '-', (string) $part) ?: 'unknown',
            [$installId, $sourceClass, $resourceId, $version, $action],
        );

        return 'cms:' . implode(':', $parts);
    }
}
