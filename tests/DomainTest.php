<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$root = dirname(__DIR__);
$requiredFiles = [
    '_build/build.transport.php',
    'core/components/vedismm/elements/plugins/vedismm.plugin.php',
    'core/components/vedismm/processors/submit.class.php',
    'core/components/vedismm/lexicon/en/default.inc.php',
    'core/components/vedismm/lexicon/ru/default.inc.php',
    'assets/components/vedismm/connector.php',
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
    && $mapped['media_ids'] === [301]);
modx_check('legacy MODX mapping defaults tracking off',
    ($mapped['options']['tracking'] ?? null) === [
        'shorten_links' => false,
        'add_source' => false,
    ],
    $mapped);
modx_check('MODX request body contains only canonical PostCreateRequest fields',
    array_keys($mapped) === [
        'title', 'content', 'link', 'account_ids', 'group_ids', 'media_ids', 'options',
    ],
    array_keys($mapped));

$trackedDraft = new \VediSMM\MODX\Domain\DraftInput(
    'Tracked',
    'Body',
    'https://example.test/tracked',
    [],
    [],
    [],
    ['cms' => 'modx'],
    true,
    true,
);
modx_check('DraftInput emits explicit booleans only under options.tracking',
    ($trackedDraft->toArray()['options'] ?? null) === [
        'tracking' => [
            'shorten_links' => true,
            'add_source' => true,
        ],
    ]
    && !array_key_exists('shorten_links', $trackedDraft->toArray())
    && !array_key_exists('add_source', $trackedDraft->toArray()),
    $trackedDraft->toArray());

$mappedTracking = \VediSMM\MODX\Service\ContentMapper::fromResource([], [], [
    'shorten_links' => '1',
    'add_source' => 1,
])->toArray();
modx_check('MODX mapper accepts only native explicit enabled values',
    ($mappedTracking['options']['tracking'] ?? null) === [
        'shorten_links' => true,
        'add_source' => true,
    ]);

$mappedTruthy = \VediSMM\MODX\Service\ContentMapper::fromResource([], [], [
    'shorten_links' => 'true',
    'add_source' => 'on',
])->toArray();
modx_check('MODX mapper rejects generic truthy strings',
    ($mappedTruthy['options']['tracking'] ?? null) === [
        'shorten_links' => false,
        'add_source' => false,
    ],
    $mappedTruthy);

$mappedDependent = \VediSMM\MODX\Service\ContentMapper::fromResource([], [], [
    'shorten_links' => false,
    'add_source' => true,
])->toArray();
modx_check('MODX mapper forces source off without shortening',
    ($mappedDependent['options']['tracking']['add_source'] ?? null) === false);

modx_check('idempotency key uses MODX resource id and editedon',
    \VediSMM\MODX\Domain\Idempotency::forAction('install-abc', 'modResource', 42, 1784595600, 'draft') === 'cms:install-abc:modResource:42:1784595600:draft');

$connectorSource = is_file($root . '/assets/components/vedismm/connector.php')
    ? (string) file_get_contents($root . '/assets/components/vedismm/connector.php')
    : '';
$processorSource = (string) file_get_contents($root . '/core/components/vedismm/processors/submit.class.php');
$pluginSource = (string) file_get_contents($root . '/core/components/vedismm/elements/plugins/vedismm.plugin.php');
modx_check('native connector enforces MODAUTH before dispatching the processor',
    str_contains($connectorSource, 'MODX_CONNECTORS_PATH')
    && str_contains($connectorSource, "'processors_path'")
    && !str_contains($connectorSource, "define('MODX_REQP', false)"),
    $connectorSource);
modx_check('processor keeps save_document policy behind native connector CSRF',
    str_contains($processorSource, "hasPermission('save_document')")
    && !str_contains($processorSource, 'csrf_token')
    && !str_contains($processorSource, '$_SESSION')
    && !str_contains($pluginSource, 'vedismm_csrf_token'));
modx_check('processor maps nested tracking form values into submission context',
    str_contains($processorSource, "getProperty('tracking'")
    && str_contains($processorSource, "'tracking'"));

$controller = new class {
    /** @var array<int,string> */
    public array $scripts = [];
    public string $html = '';
    public function addLexiconTopic(string $topic): void {}
    public function addJavascript(string $url): void { $this->scripts[] = $url; }
    public function addHtml(string $html): void { $this->html = $html; }
};
$modx = new class($controller) {
    public object $event;
    public function __construct(public readonly object $controller)
    {
        $this->event = (object) ['name' => 'OnDocFormPrerender'];
    }
    public function getOption(string $key): string
    {
        return ['assets_url' => '/assets/', 'manager_url' => '/manager/'][$key] ?? '';
    }
};
$resource = new class {
    public function get(string $key): int { return $key === 'id' ? 42 : 0; }
};
include $root . '/core/components/vedismm/elements/plugins/vedismm.plugin.php';
preg_match('/window\\.VediSMMConfig = (.+);<\\/script>$/', $controller->html, $configMatch);
$managerConfig = json_decode($configMatch[1] ?? '{}', true);
modx_check('manager config points at the packaged root assets connector',
    ($controller->scripts[0] ?? null) === '/assets/components/vedismm/js/mgr/vedismm.js'
    && ($managerConfig['connectorUrl'] ?? null) === '/assets/components/vedismm/connector.php'
    && ($managerConfig['resourceId'] ?? null) === 42,
    $managerConfig);

$buttonDraft = \VediSMM\MODX\Service\ContentMapper::fromResource([], [], ['vk_message_button' => '1'])->toArray();
$plainDraft = \VediSMM\MODX\Service\ContentMapper::fromResource([], [], ['vk_message_button' => '0'])->toArray();
modx_check('VK community button is opt-in, top-level and independent of link tracking',
    ($buttonDraft['vk_message_button'] ?? false) === true && !isset($plainDraft['vk_message_button'])
    && !isset($buttonDraft['options']['tracking']['vk_message_button'])
    && $buttonDraft['options'] === $plainDraft['options']);

modx_finish();
