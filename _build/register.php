<?php

declare(strict_types=1);

use MODX\Revolution\modNamespace;
use MODX\Revolution\modPlugin;
use MODX\Revolution\modPluginEvent;
use xPDO\Transport\xPDOTransport;

$modx = $transport->xpdo;
$plugin = $modx->getObject(modPlugin::class, ['name' => 'VediSMM']);
$namespace = $modx->getObject(modNamespace::class, 'vedismm');
$code = 'require MODX_CORE_PATH . "components/vedismm/elements/plugins/vedismm.plugin.php";';

if ($options[xPDOTransport::PACKAGE_ACTION] === xPDOTransport::ACTION_UNINSTALL) {
    if ($plugin && $plugin->get('plugincode') === $code && !$plugin->remove()) {
        return false;
    }
    return !$namespace || $namespace->remove();
}

$namespace = $namespace ?: $modx->newObject(modNamespace::class);
$namespace->set('name', 'vedismm');
$namespace->set('path', '{core_path}components/vedismm/');
$namespace->set('assets_path', '{assets_path}components/vedismm/');
if (!$namespace->save()) {
    return false;
}
$plugin = $plugin ?: $modx->newObject(modPlugin::class);
$plugin->set('name', 'VediSMM');
$plugin->set('plugincode', $code);
if (!$plugin->save()) {
    return false;
}
$key = ['pluginid' => $plugin->get('id'), 'event' => 'OnDocFormPrerender'];
if ($modx->getObject(modPluginEvent::class, $key)) {
    return true;
}
$event = $modx->newObject(modPluginEvent::class);
$event->fromArray($key, '', true);
return $event->save();
