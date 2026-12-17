<?php

declare(strict_types=1);

use xPDO\Transport\xPDOFileVehicle;
use xPDO\Transport\xPDOScriptVehicle;
use xPDO\Transport\xPDOTransport;
use xPDO\xPDO;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

$xpdo = new xPDO('sqlite::memory:');
$package = new xPDOTransport($xpdo, 'vedismm-1.4.0-pl', $argv[1] . '/');
$package->attributes = [
    'license' => file_get_contents($root . '/LICENSE'),
    'readme' => file_get_contents($root . '/docs/ru/guide.md') . "\n" . file_get_contents($root . '/docs/en/guide.md'),
    'changelog' => file_get_contents($root . '/CHANGELOG.md'),
];
foreach (['core' => 'MODX_CORE_PATH', 'assets' => 'MODX_ASSETS_PATH'] as $directory => $constant) {
    $files = [
        'source' => $root . '/' . $directory . '/components/vedismm',
        'target' => 'return ' . $constant . ' . "components/";',
    ];
    if (!$package->put($files, ['vehicle_class' => xPDOFileVehicle::class])) {
        throw new RuntimeException("Cannot package $directory");
    }
}
if (!$package->put(['source' => __DIR__ . '/register.php'], ['vehicle_class' => xPDOScriptVehicle::class])
    || !$package->pack()) {
    throw new RuntimeException('Cannot build transport');
}
