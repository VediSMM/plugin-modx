<?php

declare(strict_types=1);

use VediSMM\MODX\Service\SubmissionService;
use VediSMM\MODX\Service\VediSMMGateway;

if (!$modx->user->checkPolicy('save_document')) {
    return $modx->error->failure($modx->lexicon('vedismm.permission_denied'));
}

$csrfToken = (string) ($_POST['csrf_token'] ?? '');
if ($csrfToken === '' || !hash_equals((string) ($_SESSION['vedismm_csrf_token'] ?? ''), $csrfToken)) {
    return $modx->error->failure($modx->lexicon('vedismm.invalid_csrf'));
}

$resourceId = (int) ($_POST['resource_id'] ?? 0);
$resource = $modx->getObject('modResource', $resourceId);
if (!$resource) {
    return $modx->error->failure($modx->lexicon('vedismm.resource_not_found'));
}

$service = new SubmissionService(
    new VediSMMGateway(
        (string) $modx->getOption('vedismm.api_token'),
        (string) $modx->getOption('vedismm.api_base_url', null, 'https://vedismm.ru/api/v1')
    ),
    (string) $modx->getOption('site_id', null, 'modx')
);

$result = $service->submitResource(
    [
        'id' => $resource->get('id'),
        'pagetitle' => $resource->get('pagetitle'),
        'content' => $resource->getContent(),
        'uri' => $resource->get('uri'),
        'site_url' => $modx->getOption('site_url'),
        'editedon' => $resource->get('editedon') ?: time(),
    ],
    [
        'account_ids' => $_POST['account_ids'] ?? [],
        'group_ids' => $_POST['group_ids'] ?? [],
        'media_ids' => $_POST['media_ids'] ?? [],
    ],
    ['has_permission' => true, 'csrf_valid' => true, 'action' => (string) ($_POST['action'] ?? 'draft')]
);

return $modx->error->success('', $result);
