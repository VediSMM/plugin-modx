<?php

declare(strict_types=1);

namespace VediSMM\MODX\Service;

use RuntimeException;
use VediSMM\MODX\Domain\Idempotency;

final class SubmissionService
{
    public function __construct(
        private readonly VediSMMGateway $gateway,
        private readonly string $installId,
    ) {
    }

    /**
     * @param array<string, mixed> $resource
     * @param array{account_ids?: list<mixed>, group_ids?: list<mixed>, media_ids?: list<mixed>} $selection
     * @param array{has_permission?: bool, csrf_valid?: bool, action?: string, tracking?: array<string, mixed>} $context
     * @return array<string, mixed>
     */
    public function submitResource(array $resource, array $selection, array $context): array
    {
        $this->assertAuthorized($context);
        $resourceId = (int) ($resource['id'] ?? 0);
        $version = (int) ($resource['editedon'] ?? 1);
        $tracking = is_array($context['tracking'] ?? null) ? $context['tracking'] : [];
        // Only a draft may acquire a destination without an explicit selection.
        $account = getenv('VEDISMM_VK_ACCOUNT_ID');
        $accountKey = '';
        if ($account !== false && $account !== '') {
            $ids = $selection['account_ids'] ?? [];
            if (!preg_match('/^[1-9][0-9]{0,9}$/D', $account) || (string) (int) $account !== $account || (int) $account > 4294967295
                || !empty($selection['group_ids'])
                || ($ids !== [(int) $account] && $ids !== [$account]
                    && ($ids !== [] || ($context['action'] ?? 'draft') !== 'draft'))) {
                throw new RuntimeException('community_token_restricted', 403);
            }
            $selection['account_ids'] = [(int) $account];
            $accountKey = ':vk-' . $account;
        }
        $input = ContentMapper::fromResource($resource, $selection, $tracking)->toArray();
        $draftResponse = $this->gateway->createDraft(
            $input,
            Idempotency::forAction($this->installId, 'modResource', $resourceId, $version, 'draft') . $accountKey
                . (!empty($input['vk_message_button']) ? ':vk-message' : ''),
        );
        $data = $draftResponse['body']['data'] ?? [];
        $postId = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$postId || ($data['status'] ?? '') !== 'draft') {
            throw new RuntimeException('vedismm_invalid_response');
        }
        $postVersion = (int) ($draftResponse['body']['data']['version'] ?? 1);
        $auditRequestId = $draftResponse['headers']['Request-Id'] ?? null;
        $result = [
            'post_id' => $postId,
            'status' => $draftResponse['body']['data']['status'] ?? 'draft',
            'audit' => ['request_id' => $auditRequestId],
        ];

        if (($context['action'] ?? 'draft') === 'publish') {
            $publishResponse = $this->gateway->publish($postId, $postVersion, Idempotency::forAction($this->installId, 'modResource', $resourceId, $version, 'publish') . $accountKey);
            $result['job_id'] = (int) ($publishResponse['body']['data']['id'] ?? 0);
            $result['status'] = $publishResponse['body']['data']['status'] ?? 'queued';
            $result['audit']['request_id'] = $publishResponse['headers']['Request-Id'] ?? $auditRequestId;
        }

        return $result;
    }

    /**
     * @param array{has_permission?: bool, csrf_valid?: bool} $context
     */
    private function assertAuthorized(array $context): void
    {
        if (($context['has_permission'] ?? false) !== true) {
            throw new RuntimeException('vedismm_permission_denied');
        }
        if (($context['csrf_valid'] ?? false) !== true) {
            throw new RuntimeException('vedismm_invalid_csrf');
        }
    }
}
