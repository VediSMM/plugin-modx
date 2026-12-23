<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$calls = [];
$transport = static function (array $request) use (&$calls): array {
    $calls[] = $request;
    if ($request['path'] === '/posts') {
        return ['headers' => ['Request-Id' => 'fixture-draft'], 'body' => ['data' => ['id' => 301, 'status' => 'draft', 'version' => 1]]];
    }
    if ($request['path'] === '/posts/301/publish') {
        return ['headers' => ['Request-Id' => 'fixture-publish'], 'body' => ['data' => ['id' => 401, 'status' => 'queued']]];
    }

    throw new RuntimeException('unexpected path ' . $request['path']);
};

$service = new \VediSMM\MODX\Service\SubmissionService(
    new \VediSMM\MODX\Service\VediSMMGateway('secret-token', 'https://vedismm.ru/api/v1', $transport),
    'install-abc'
);

// A restricted token must send exactly one connection ID. No silent retargeting.
$scopedDraft = static fn (array $targets) => $service->submitResource(['id'=>42, 'product_id'=>42, 'uid'=>42, 'title'=>'Title', 'name'=>'Title'], $targets, ['has_permission'=>true, 'csrf_valid'=>true] + ['action'=>'draft']);
putenv('VEDISMM_VK_ACCOUNT_ID=42');
try {
    $scopedDraft([]);
    $scopedDraft([]);
    putenv('VEDISMM_VK_ACCOUNT_ID=43');
    $scopedDraft([]);
    if ($calls[0]['body']['account_ids'] !== [42] || $calls[2]['body']['account_ids'] !== [43]
        || $calls[0]['headers']['Idempotency-Key'] !== $calls[1]['headers']['Idempotency-Key']
        || $calls[0]['headers']['Idempotency-Key'] === $calls[2]['headers']['Idempotency-Key']) {
        throw new LogicException('Invalid community draft or replay key');
    }
    foreach ([['account_ids'=>[42]], ['group_ids'=>[7]], []] as $selection) {
        if (!$selection) {
            putenv('VEDISMM_VK_ACCOUNT_ID=42x');
        }
        try {
            $scopedDraft($selection);
            throw new LogicException('Unsafe community selection accepted');
        } catch (RuntimeException $e) {
            if ($e->getMessage() !== 'community_token_restricted') {
                throw $e;
            }
        }
    }
    if (count($calls) !== 3) {
        throw new LogicException('Invalid selection reached the API');
    }
} finally {
    putenv('VEDISMM_VK_ACCOUNT_ID');
    $calls = [];
}

$result = $service->submitResource([
    'id' => 42,
    'pagetitle' => 'Title',
    'content' => '<p>Body</p>',
    'uri' => 'title',
    'site_url' => 'https://example.test/',
    'editedon' => 1784595600,
], ['account_ids' => ['101'], 'group_ids' => [], 'media_ids' => []], [
    'has_permission' => true,
    'csrf_valid' => true,
    'action' => 'publish',
    'tracking' => ['shorten_links' => '1', 'add_source' => '1'],
]);

modx_check('submission creates draft and versioned publish request',
    $result['post_id'] === 301
    && $result['job_id'] === 401
    && $calls[0]['headers']['Authorization'] === 'Bearer secret-token'
    && $calls[0]['headers']['X-VediSMM-Client'] === 'plugin-modx'
    && $calls[0]['headers']['Idempotency-Key'] === 'cms:install-abc:modResource:42:1784595600:draft'
    && $calls[1]['path'] === '/posts/301/publish'
    && $calls[1]['headers']['Idempotency-Key'] === 'cms:install-abc:modResource:42:1784595600:publish'
    && $calls[1]['body'] === ['version' => 1]
    && $result['audit']['request_id'] === 'fixture-publish');
modx_check('gateway keeps tracking nested and resource URLs unchanged',
    ($calls[0]['body']['options']['tracking'] ?? null) === [
        'shorten_links' => true,
        'add_source' => true,
    ]
    && !array_key_exists('shorten_links', $calls[0]['body'])
    && !array_key_exists('add_source', $calls[0]['body'])
    && $calls[0]['body']['link'] === 'https://example.test/title'
    && $calls[0]['body']['content'] === 'Body',
    $calls[0]['body'] ?? null);

foreach ([
    ['has_permission' => false, 'csrf_valid' => true, 'code' => 'vedismm_permission_denied'],
    ['has_permission' => true, 'csrf_valid' => false, 'code' => 'vedismm_invalid_csrf'],
] as $case) {
    try {
        $service->submitResource(['id' => 42, 'pagetitle' => 'Title'], [], ['action' => 'draft'] + $case);
        modx_check($case['code'], false);
    } catch (RuntimeException $exception) {
        modx_check($case['code'], $exception->getMessage() === $case['code']);
    }
}

$settingsSource = (string) file_get_contents(dirname(__DIR__) . '/core/components/vedismm/src/Service/SettingsStore.php');
modx_check('settings store keeps token out of exported package metadata',
    str_contains($settingsSource, 'saveApiToken')
    && str_contains($settingsSource, 'vedismm.api_token')
    && str_contains($settingsSource, 'redactTokenForExport'));


foreach ([[], ['id' => 0, 'status' => 'draft'], ['id' => 13, 'status' => 'published'], ['id' => 13]] as $data) {
    $malformed = new \VediSMM\MODX\Service\SubmissionService(
        new \VediSMM\MODX\Service\VediSMMGateway(
            'fixture',
            'https://example.test',
            static fn (array $request): array => ['status' => 201, 'body' => ['data' => $data]],
        ),
        'fixture',
    );
    try {
        $malformed->submitResource([], [], ['has_permission' => true, 'csrf_valid' => true]);
        modx_check('reject unconfirmed draft', false);
    } catch (RuntimeException $exception) {
        modx_check('reject unconfirmed draft', $exception->getMessage() === 'vedismm_invalid_response');
    }
}

modx_finish();
