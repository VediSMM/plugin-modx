<?php

declare(strict_types=1);

if (($modx->event->name ?? '') !== 'OnDocFormPrerender') {
    return;
}

$modx->controller->addLexiconTopic('vedismm:default');
$modx->controller->addJavascript($modx->getOption('assets_url') . 'components/vedismm/js/mgr/vedismm.js');
$modx->controller->addHtml('<script>window.VediSMMConfig = ' . json_encode([
    'connectorUrl' => $modx->getOption('assets_url') . 'components/vedismm/connector.php',
    'configured' => trim((string) getenv('VEDISMM_API_TOKEN')) !== '',
    'iconUrl' => $modx->getOption('assets_url') . 'components/vedismm/vedi.png',
    'resourceId' => isset($resource) && is_object($resource) ? (int) $resource->get('id') : 0,
], JSON_HEX_TAG | JSON_THROW_ON_ERROR) . ';</script>');
