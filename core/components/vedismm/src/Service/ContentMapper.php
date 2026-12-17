<?php

declare(strict_types=1);

namespace VediSMM\MODX\Service;

use VediSMM\MODX\Domain\DraftInput;
use VediSMM\MODX\Domain\Normalizer;

final class ContentMapper
{
    /**
     * @param array<string, mixed> $resource
     * @param array{account_ids?: list<mixed>, group_ids?: list<mixed>, media_ids?: list<mixed>} $selection
     * @param array<string, mixed> $tracking
     */
    public static function fromResource(array $resource, array $selection, array $tracking = []): DraftInput
    {
        $title = Normalizer::text($resource['pagetitle'] ?? 'MODX resource');
        $content = Normalizer::text($resource['content'] ?? '') ?: $title;

        return new DraftInput(
            $title,
            $content,
            $resource['url'] ?? Normalizer::resourceUrl($resource['site_url'] ?? '', $resource['uri'] ?? ''),
            Normalizer::ids($selection['account_ids'] ?? []),
            Normalizer::ids($selection['group_ids'] ?? []),
            Normalizer::ids($selection['media_ids'] ?? []),
            [
                'cms' => 'modx',
                'source_class' => 'modResource',
                'source_id' => (string) ($resource['id'] ?? ''),
                'source_version' => (string) ($resource['editedon'] ?? '1'),
            ],
            self::enabled($tracking['shorten_links'] ?? false),
            self::enabled($tracking['add_source'] ?? false),
            self::enabled($tracking['vk_message_button'] ?? false),
        );
    }

    private static function enabled(mixed $value): bool
    {
        return $value === true || $value === 1 || $value === '1';
    }
}
