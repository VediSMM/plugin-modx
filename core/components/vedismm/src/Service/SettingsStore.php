<?php

declare(strict_types=1);

namespace VediSMM\MODX\Service;

final class SettingsStore
{
    /**
     * @param array<string, mixed> $modxLike
     */
    public function saveApiToken(array $modxLike, string $token): void
    {
        if (isset($modxLike['setOption']) && is_callable($modxLike['setOption'])) {
            $modxLike['setOption']('vedismm.api_token', $token);
        }
    }

    /**
     * @param array<string, mixed> $metadata
     * @return array<string, mixed>
     */
    public function redactTokenForExport(array $metadata): array
    {
        unset($metadata['vedismm.api_token'], $metadata['api_token'], $metadata['token']);

        return $metadata;
    }
}
