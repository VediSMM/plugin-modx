<?php

declare(strict_types=1);

if (($modx->event->name ?? '') !== 'OnDocFormPrerender') {
    return;
}

$modx->controller->addLexiconTopic('vedismm:default');
$modx->controller->addJavascript($modx->getOption('assets_url') . 'components/vedismm/js/mgr/vedismm.js');
$modx->controller->addHtml('<script>window.VediSMMConfig = ' . json_encode([
    'connectorUrl' => $modx->getOption('manager_url') . 'assets/components/vedismm/connector.php',
    'resourceId' => isset($resource) && is_object($resource) ? (int) $resource->get('id') : 0,
], JSON_THROW_ON_ERROR) . ';</script>');
