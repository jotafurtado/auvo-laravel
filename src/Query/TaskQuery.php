<?php

namespace Jcf\Auvo\Query;

use DateTimeInterface;
use Jcf\Auvo\Enums\TaskPriority;
use Jcf\Auvo\Enums\TaskStatusFilter;
use Jcf\Auvo\Exceptions\AuvoException;
use Jcf\Auvo\Http\AuvoResponse;
use Jcf\Auvo\Http\Client;
use Jcf\Auvo\Query\Concerns\CreatesRecords;
use Jcf\Auvo\Query\Concerns\DeletesRecords;
use Jcf\Auvo\Query\Concerns\ManagesAttachments;
use Jcf\Auvo\Query\Concerns\UpdatesRecords;
use Jcf\Auvo\Query\Concerns\UpsertsRecords;

/**
 * Tarefas (ordens de serviço de campo).
 */
class TaskQuery extends QueryBuilder
{
    use CreatesRecords, DeletesRecords, ManagesAttachments, UpdatesRecords, UpsertsRecords;

    public function __construct(Client $client)
    {
        parent::__construct($client, '/tasks');
    }

    /**
     * Filtra pelo período agendado, com os dois dias incluídos.
     */
    public function period(DateTimeInterface|string $startDate, DateTimeInterface|string $endDate): static
    {
        return $this
            ->where('startDate', $this->dateTime($startDate))
            ->where('endDate', $this->dateTime($endDate, '23:59:59'));
    }

    /**
     * Filtra pelas alteradas a partir da data. Serve de cursor em sincronização incremental.
     */
    public function dateLastUpdate(DateTimeInterface|string $date): static
    {
        return $this->where('dateLastUpdate', $this->dateTime($date));
    }

    /**
     * Filtra por uma única tarefa.
     */
    public function taskId(int $taskId): static
    {
        return $this->where('taskID', $taskId);
    }

    /**
     * Filtra pelo ID externo. A API responde HTTP 400 quando ele não existe.
     */
    public function externalId(string $externalId): static
    {
        return $this->where('externalId', $externalId);
    }

    /**
     * Filtra pelo colaborador responsável.
     */
    public function userId(int $userId): static
    {
        return $this->where('idUserTo', $userId);
    }

    /**
     * Filtra pela equipe.
     */
    public function teamId(int $teamId): static
    {
        return $this->where('teamId', $teamId);
    }

    /**
     * Filtra pelo cliente.
     */
    public function customerId(int $customerId): static
    {
        return $this->where('customerId', $customerId);
    }

    /**
     * Filtra pelo grupo de clientes.
     */
    public function customerGroupId(int $customerGroupId): static
    {
        return $this->where('customerGroupId', $customerGroupId);
    }

    /**
     * Filtra pelo tipo de tarefa.
     */
    public function type(int $taskTypeId): static
    {
        return $this->where('type', $taskTypeId);
    }

    /**
     * Filtra por vários tipos de tarefa, separados por vírgula.
     */
    public function typeList(string $csv): static
    {
        return $this->where('typeList', $csv);
    }

    /**
     * Filtra pela situação.
     */
    public function status(TaskStatusFilter|int $status): static
    {
        return $this->where('status', $status instanceof TaskStatusFilter ? $status->value : $status);
    }

    /**
     * Filtra as tarefas ainda não finalizadas.
     */
    public function scheduled(): static
    {
        return $this->status(TaskStatusFilter::NotFinished);
    }

    /**
     * Filtra as tarefas finalizadas, de forma automática ou manual.
     */
    public function completed(): static
    {
        return $this->status(TaskStatusFilter::Finished);
    }

    /**
     * Filtra pela prioridade.
     */
    public function priority(TaskPriority|int $priority): static
    {
        return $this->where('priority', $priority instanceof TaskPriority ? $priority->value : $priority);
    }

    /**
     * Filtra pelo texto da orientação.
     */
    public function orientation(string $orientation): static
    {
        return $this->where('orientation', $orientation);
    }

    /**
     * Filtra pelos questionários respondidos.
     */
    public function questionnaireIds(int ...$ids): static
    {
        return $this->where('questionnairesId', implode(',', $ids));
    }

    /**
     * Inclui o CPF ou CNPJ do cliente na resposta.
     */
    public function withCustomerDocument(): static
    {
        return $this->where('showCustomerDocument', true);
    }

    /**
     * Limita os campos da resposta, separados por vírgula. Deixa a leitura bem mais leve.
     */
    public function selectFields(string $fields): static
    {
        return $this->param('selectfields', $fields);
    }

    /**
     * Consulta as tarefas excluídas, com os mesmos filtros da listagem.
     */
    public function deleted(): static
    {
        if (! str_ends_with($this->endpoint, '/GetDeletedTasks')) {
            $this->endpoint .= '/GetDeletedTasks';
        }

        return $this;
    }

    /**
     * Busca o detalhe completo de uma tarefa.
     *
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function detail(int $taskId): array
    {
        $response = (clone $this)->find($taskId)->get();

        return $response instanceof AuvoResponse ? ($response->entityList()->first() ?? []) : $response;
    }

    /**
     * Inclui ou altera produtos da tarefa selecionada por `find()`.
     *
     * @param  list<array<string, mixed>>  $products
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function setProducts(array $products): array
    {
        return $this->client->send('PUT', $this->resourceUri('/products'), ['taskProducts' => $products]);
    }

    /**
     * Remove produtos da tarefa.
     *
     * @param  list<string>  $productIds
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function removeProducts(array $productIds): array
    {
        return $this->client->send('DELETE', $this->resourceUri('/products'), $productIds);
    }

    /**
     * Inclui ou altera serviços da tarefa selecionada por `find()`.
     *
     * @param  list<array<string, mixed>>  $services
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function setServices(array $services): array
    {
        return $this->client->send('PUT', $this->resourceUri('/services'), ['taskServices' => $services]);
    }

    /**
     * Remove serviços da tarefa.
     *
     * @param  list<string>  $serviceIds
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function removeServices(array $serviceIds): array
    {
        return $this->client->send('DELETE', $this->resourceUri('/services'), $serviceIds);
    }

    /**
     * Inclui ou altera custos adicionais da tarefa selecionada por `find()`.
     *
     * @param  list<array<string, mixed>>  $costs
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function setAdditionalCosts(array $costs): array
    {
        return $this->client->send('PUT', $this->resourceUri('/additional-costs'), ['taskAdditionalCosts' => $costs]);
    }

    /**
     * Remove custos adicionais da tarefa.
     *
     * @param  list<string>  $costIds
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function removeAdditionalCosts(array $costIds): array
    {
        return $this->client->send('DELETE', $this->resourceUri('/additional-costs'), $costIds);
    }

    /**
     * Envia respostas de questionário, de 1 a 100 por requisição.
     *
     * A API responde 202: o lote foi aceito, mas ainda não gravado. Confirme lendo a tarefa depois.
     *
     * @param  list<array{itemId: string, checklistId: int, questionId: int, answer: string, equipmentId?: int|null}>  $answers
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function answerQuestionnaire(array $answers): array
    {
        return $this->client->send('PUT', $this->resourceUri('/questionnaire-response'), ['answers' => $answers]);
    }
}
