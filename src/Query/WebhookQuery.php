<?php

namespace Jcf\Auvo\Query;

use Jcf\Auvo\Enums\WebhookAction;
use Jcf\Auvo\Enums\WebhookEntity;
use Jcf\Auvo\Exceptions\AuvoException;
use Jcf\Auvo\Http\Client;
use Jcf\Auvo\Query\Concerns\CreatesRecords;
use Jcf\Auvo\Query\Concerns\DeletesRecords;

/**
 * Webhooks cadastrados na conta.
 */
class WebhookQuery extends QueryBuilder
{
    use CreatesRecords, DeletesRecords;

    public function __construct(Client $client)
    {
        parent::__construct($client, '/webhooks');
    }

    /**
     * Filtra pelo ID.
     */
    public function id(int $id): static
    {
        return $this->where('id', $id);
    }

    /**
     * Filtra pela entidade observada.
     */
    public function entity(WebhookEntity|int $entity): static
    {
        return $this->where('entity', $entity instanceof WebhookEntity ? $entity->value : $entity);
    }

    /**
     * Filtra pela ação observada.
     */
    public function action(WebhookAction|int $action): static
    {
        return $this->where('action', $action instanceof WebhookAction ? $action->value : $action);
    }

    /**
     * Filtra pela situação.
     */
    public function active(bool $active = true): static
    {
        return $this->where('active', $active);
    }

    /**
     * Cadastra um webhook, ou altera o existente quando `$id` é informado.
     *
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function register(WebhookEntity $entity, WebhookAction $action, string $url, bool $active = true, int $id = 0): array
    {
        return $this->create([
            'id' => $id,
            'entity' => $entity->value,
            'action' => $action->value,
            'targetUrl' => $url,
            'active' => $active,
        ]);
    }
}
