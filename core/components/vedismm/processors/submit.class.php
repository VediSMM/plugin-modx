<?php

declare(strict_types=1);

use MODX\Revolution\modResource;
use MODX\Revolution\Processors\Processor;
use VediSMM\MODX\Service\SubmissionService;
use VediSMM\MODX\Service\VediSMMGateway;

final class VediSMMSubmitProcessor extends Processor
{
    public function getLanguageTopics(): array
    {
        return ['vedismm:default'];
    }

    public function process()
    {
        $modx = $this->modx;
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !$modx->hasPermission('save_document')
            || $this->getProperty('publish_action', 'draft') !== 'draft') {
            return $this->failure($modx->lexicon('vedismm.permission_denied'));
        }

        $id = (int) $this->getProperty('resource_id');
        $resource = $id > 0 ? $modx->getObject(modResource::class, $id) : null;
        if (!$resource || $resource->get('deleted')) {
            return $this->failure($modx->lexicon('vedismm.save_first'));
        }
        if (!$resource->checkPolicy('save') || !$resource->checkPolicy('view')) {
            return $this->failure($modx->lexicon('vedismm.permission_denied'));
        }

        $token = trim((string) getenv('VEDISMM_API_TOKEN'));
        if ($token === '') {
            return $this->failure($modx->lexicon('vedismm.setup'));
        }
        try {
            $url = $modx->makeUrl($id, $resource->get('context_key'), '', 'full');
            $service = new SubmissionService(
                new VediSMMGateway($token),
                substr(hash('sha256', MODX_BASE_PATH), 0, 16)
            );
            $tracking = $this->getProperty('tracking', []);
            $result = $service->submitResource([
                'id' => $id,
                'pagetitle' => $resource->get('pagetitle'),
                'content' => $resource->get('content'),
                'url' => $url,
                'editedon' => $resource->get('editedon') ?: $resource->get('createdon'),
            ], [], [
                'has_permission' => true,
                'csrf_valid' => true,
                'action' => 'draft',
                'tracking' => is_array($tracking) ? $tracking : [],
            ]);
        } catch (Throwable $exception) {
            $key = match ($exception->getCode()) {
                401 => 'invalid_token',
                403 => 'missing_scope',
                422 => 'invalid_content',
                default => 'failed',
            };
            return $this->failure($modx->lexicon('vedismm.' . $key));
        }

        return $this->success('', ['post_id' => $result['post_id']]);
    }
}

return VediSMMSubmitProcessor::class;
