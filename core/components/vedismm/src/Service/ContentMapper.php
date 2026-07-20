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
     */
    public static function fromResource(array $resource, array $selection): DraftInput
    {
        $title = Normalizer::text($resource['pagetitle'] ?? 'MODX resource');
        $content = Normalizer::text($resource['content'] ?? '') ?: $title;

        return new DraftInput(
            $title,
            $content,
            Normalizer::resourceUrl($resource['site_url'] ?? '', $resource['uri'] ?? ''),
            Normalizer::ids($selection['account_ids'] ?? []),
            Normalizer::ids($selection['group_ids'] ?? []),
            Normalizer::ids($selection['media_ids'] ?? []),
            [
                'cms' => 'modx',
                'source_class' => 'modResource',
                'source_id' => (string) ($resource['id'] ?? ''),
                'source_version' => (string) ($resource['editedon'] ?? '1'),
            ],
        );
    }
}
