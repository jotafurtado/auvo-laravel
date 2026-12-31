<?php

namespace Jcf\Auvo\Query;

use Jcf\Auvo\Exceptions\AuvoException;
use Jcf\Auvo\Http\Client;
use Jcf\Auvo\Query\Concerns\CreatesRecords;
use Jcf\Auvo\Query\Concerns\DeletesRecords;
use Jcf\Auvo\Query\Concerns\FiltersByDescription;
use Jcf\Auvo\Query\Concerns\FiltersByPeriod;
use Jcf\Auvo\Query\Concerns\UpdatesRecords;

/**
 * Despesas.
 */
class ExpenseQuery extends QueryBuilder
{
    use CreatesRecords, DeletesRecords, FiltersByDescription, FiltersByPeriod, UpdatesRecords;

    public function __construct(Client $client)
    {
        parent::__construct($client, '/expenses');
    }

    /**
     * Filtra pelo colaborador.
     */
    public function userId(int $userId): static
    {
        return $this->where('userToId', $userId);
    }

    /**
     * Filtra pelo tipo de despesa.
     */
    public function type(int $type): static
    {
        return $this->where('type', $type);
    }

    /**
     * Troca o comprovante da despesa selecionada por `find()`.
     *
     * @param  array{name: string, file: string}|null  $attachment  Nome com extensão e conteúdo em base64
     * @param  bool  $deleteExisting  Remove o comprovante atual
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function attach(?array $attachment, bool $deleteExisting = false): array
    {
        return $this->client->send('PUT', $this->resourceUri('/attachments'), [
            'deleteAttachment' => $deleteExisting,
            'attachment' => $attachment,
        ]);
    }
}
