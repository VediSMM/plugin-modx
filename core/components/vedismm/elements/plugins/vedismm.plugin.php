<?php

declare(strict_types=1);

if (($modx->event->name ?? '') !== 'OnDocFormPrerender') {
    return;
}

$_SESSION['vedismm_csrf_token'] = $_SESSION['vedismm_csrf_token'] ?? bin2hex(random_bytes(16));
$modx->controller->addLexiconTopic('vedismm:default');
$modx->controller->addJavascript($modx->getOption('assets_url') . 'components/vedismm/js/mgr/vedismm.js');
$modx->controller->addHtml('<script>window.VediSMMConfig = ' . json_encode([
    'connectorUrl' => $modx->getOption('manager_url') . 'assets/components/vedismm/connector.php',
    'csrfToken' => $_SESSION['vedismm_csrf_token'],
], JSON_THROW_ON_ERROR) . ';</script>');
