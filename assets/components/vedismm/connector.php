<?php

declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($_POST['action'] ?? '') !== 'submit'
    || ($_REQUEST['ctx'] ?? 'mgr') !== 'mgr') {
    http_response_code(403);
    exit;
}

require_once dirname(__DIR__, 3) . '/config.core.php';
require_once MODX_CORE_PATH . 'config/' . MODX_CONFIG_KEY . '.inc.php';
require_once MODX_CONNECTORS_PATH . 'index.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'VediSMM\\MODX\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    $path = MODX_CORE_PATH . 'components/vedismm/src/' . $relative;
    if (is_file($path)) {
        require $path;
    }
});

$corePath = (string) $modx->getOption(
    'vedismm.core_path',
    null,
    MODX_CORE_PATH . 'components/vedismm/'
);
$modx->request->handleRequest([
    'processors_path' => rtrim($corePath, '/\\') . '/processors/',
    'action' => 'submit',
]);
