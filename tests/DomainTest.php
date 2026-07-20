<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$root = dirname(__DIR__);
$requiredFiles = [
    '_build/build.transport.php',
    'core/components/vedismm/elements/plugins/vedismm.plugin.php',
    'core/components/vedismm/processors/submit.php',
    'core/components/vedismm/lexicon/en/default.inc.php',
    'core/components/vedismm/lexicon/ru/default.inc.php',
    'assets/components/vedismm/js/mgr/vedismm.js',
];
foreach ($requiredFiles as $file) {
    modx_check("{$file} exists", is_file($root . '/' . $file));
}

$classes = [
    'VediSMM\\MODX\\Domain\\DraftInput',
    'VediSMM\\MODX\\Domain\\Idempotency',
    'VediSMM\\MODX\\Domain\\Normalizer',
    'VediSMM\\MODX\\Service\\ContentMapper',
    'VediSMM\\MODX\\Service\\SubmissionService',
    'VediSMM\\MODX\\Service\\VediSMMGateway',
];
foreach ($classes as $class) {
    modx_check("{$class} exists", class_exists($class));
}
if (array_filter($classes, static fn (string $class): bool => !class_exists($class)) !== []) {
    modx_finish();
}

$mapped = \VediSMM\MODX\Service\ContentMapper::fromResource([
    'id' => 42,
    'pagetitle' => '  MODX &amp; VediSMM  ',
    'content' => '<p>Hello&nbsp;<strong>MODX</strong></p>',
    'uri' => 'blog/modx-vedismm',
    'site_url' => 'https://example.test/',
    'editedon' => 1784595600,
], ['account_ids' => ['101', '101'], 'group_ids' => ['201'], 'media_ids' => ['301']])->toArray();

modx_check('resource mapper normalizes DraftInput',
    $mapped['title'] === 'MODX & VediSMM'
    && $mapped['content'] === 'Hello MODX'
    && $mapped['link'] === 'https://example.test/blog/modx-vedismm'
    && $mapped['account_ids'] === [101]
    && $mapped['group_ids'] === [201]
    && $mapped['media_ids'] === [301]
    && $mapped['metadata']['cms'] === 'modx'
    && $mapped['metadata']['source_class'] === 'modResource');

modx_check('idempotency key uses MODX resource id and editedon',
    \VediSMM\MODX\Domain\Idempotency::forAction('install-abc', 'modResource', 42, 1784595600, 'draft') === 'cms:install-abc:modResource:42:1784595600:draft');

$processorSource = (string) file_get_contents($root . '/core/components/vedismm/processors/submit.php');
modx_check('processor checks save_document policy and csrf token',
    str_contains($processorSource, "checkPolicy('save_document')")
    && str_contains($processorSource, 'csrf_token'));

modx_finish();
