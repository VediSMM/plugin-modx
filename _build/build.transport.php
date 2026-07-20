<?php

declare(strict_types=1);

$package = [
    'name' => 'VediSMM',
    'lowCaseName' => 'vedismm',
    'version' => '1.0.0',
    'release' => 'pl',
    'description' => 'Send MODX resources to VediSMM drafts and publish queues.',
    'author' => 'VediSMM',
    'license' => 'MIT',
    'settings' => [
        'vedismm.api_base_url' => 'https://vedismm.ru/api/v1',
        'vedismm.api_token' => '',
    ],
    'plugins' => [
        'VediSMM' => [
            'file' => 'core/components/vedismm/elements/plugins/vedismm.plugin.php',
            'events' => ['OnDocFormPrerender'],
        ],
    ],
];

return $package;
