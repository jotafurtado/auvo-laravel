# Auvo para Laravel

[![Versão](https://img.shields.io/packagist/v/jcf/auvo.svg?style=flat-square&label=vers%C3%A3o)](https://packagist.org/packages/jcf/auvo)
[![Testes](https://img.shields.io/github/actions/workflow/status/jotafurtado/auvo-laravel/tests.yml?branch=main&label=testes&style=flat-square)](https://github.com/jotafurtado/auvo-laravel/actions/workflows/tests.yml)
[![Licença](https://img.shields.io/packagist/l/jcf/auvo.svg?style=flat-square&label=licen%C3%A7a)](LICENSE)

Cliente Laravel para a [API v2 da Auvo](https://developer.auvo.com.br), plataforma de gestão de equipes externas. Cobre todos os recursos do contrato oficial, com consultas no estilo do Eloquent.

```php
use Jcf\Auvo\Facades\Auvo;

$tarefas = Auvo::tasks()
    ->period(now()->startOfMonth(), now())
    ->userId(123)
    ->completed()
    ->getAll();
```

Este pacote é independente e não tem vínculo com a Auvo.

## Instalação

Requer PHP 8.2 ou superior e Laravel 11, 12 ou 13.

```bash
composer require jcf/auvo
```

Preencha o `.env` com as credenciais de [Menu > Integração](https://app.auvo.com.br/integracao):

```env
AUVO_API_KEY=sua-chave
AUVO_API_TOKEN=seu-token
```

Vindo da 1.x? Leia o [guia de migração](UPGRADE.md).

## Consultas

```php
// Uma página
$resposta = Auvo::customers()->active()->pageSize(100)->get();

$resposta->entityList();   // Collection
$resposta->totalItems();
$resposta->hasMorePages();
$resposta->pluck('id');    // métodos de Collection direto na resposta

// Um registro, ou NotFoundException
$tarefa = Auvo::tasks()->first(456);

// Contagem, sem baixar os registros
Auvo::customers()->groupId(10)->count();
Auvo::equipments()->identifier('INV-001')->exists();

// Paginação do Laravel, pronta para Blade, Inertia ou JSON
return Auvo::customers()->paginate(perPage: 25);
```

### Todos os registros

```php
// Tudo em uma Collection
$clientes = Auvo::customers()->getAll();

// Sob demanda, com pouca memória
Auvo::customers()->lazy()->each(fn (array $cliente) => Sincronizar::dispatch($cliente));

// Página a página, em ordem. Devolver false interrompe
Auvo::tasks()->period($inicio, $fim)->eachPage(
    fn (Collection $tarefas, int $pagina) => Tarefa::upsert($tarefas->map(...)->all(), 'auvo_id'),
);
```

As páginas são buscadas em paralelo, quatro por vez, e entregues na ordem. Quando não precisar de todos os campos, use `selectFields()`: a resposta fica bem mais leve.

```php
Auvo::tasks()->period($inicio, $fim)->selectFields('taskID,customerId,finished')->lazy();
```

### Sincronização incremental

```php
Auvo::tasks()->period($inicio, $fim)->dateLastUpdate($ultimaSincronizacao)->lazy();
Auvo::tasks()->period($inicio, $fim)->deleted()->lazy();
```

### Condições e filtros livres

```php
Auvo::tasks()
    ->when($equipe, fn ($query) => $query->teamId($equipe))
    ->where('tags', 'urgente')
    ->get();
```

> **Atenção:** a API ignora filtro com nome desconhecido e devolve a base inteira, sem erro. Ao usar `where()`, confira o nome na [referência oficial](https://developer.auvo.com.br/openapi/api-reference). Os métodos do pacote são comparados com o contrato nos testes.

## Escritas

```php
$tarefa = Auvo::tasks()->create([
    'externalId' => 'OS-2026-001',
    'taskType' => 10,
    'idUserFrom' => 1,
    'idUserTo' => 123,
    'taskDate' => '2027-01-15T08:00:00',
    'orientation' => 'Manutenção preventiva',
    'priority' => 2,
    'customerId' => 456,
]);

Auvo::tasks()->upsert(['externalId' => 'OS-2026-001', /* ... */]);
Auvo::tasks()->find(789)->update(['orientation' => 'Levar bateria reserva']);
Auvo::tasks()->find(789)->delete();

Auvo::tasks()->find(789)->attach([['name' => 'foto.jpg', 'file' => base64_encode($conteudo)]]);
```

**Escrita nunca é repetida sozinha após falha de rede ou erro do servidor.** A única exceção é o HTTP 401 de token vencido, que a API recusa sem processar: o pacote renova o token e reenvia uma vez. Se a conexão cair no meio de um `create()`, a tarefa pode ter sido criada. Envie sempre um `externalId` e confira antes de reenviar, ou use `upsert()`, que atualiza em vez de duplicar.

`update()` monta o JSON Patch que a API exige. Nas contas a pagar e a receber, faturas e custos adicionais, que não têm PATCH, ele envia PUT: informe também os campos obrigatórios.

## Recursos

| Área | Métodos |
| --- | --- |
| Campo | `tasks`, `taskTypes`, `questionnaires`, `serviceOrders`, `tickets`, `satisfactionSurveys`, `keywords` |
| Pessoas | `users`, `teams`, `gps` |
| Clientes | `customers`, `customerGroups`, `segments` |
| Ativos e catálogo | `equipments`, `equipmentCategories`, `products`, `productCategories`, `services`, `additionalCosts` |
| Financeiro | `quotations`, `invoices`, `receivables`, `payables`, `expenses`, `expenseTypes`, `financialCategories`, `paymentMethods`, `costCenters`, `suppliers`, `bankAccounts` |
| Integração | `webhooks` |

Sub-rotas também são consultas:

```php
Auvo::customerGroups()->customers($grupoId)->getAll();
Auvo::teams()->members($equipeId)->getAll();
Auvo::tickets()->statuses()->getAll();
Auvo::equipments()->qrCode('INV-001');
```

Para uma rota que o pacote ainda não cobre, use `Auvo::resource('nova-rota')`. Para controle total, `Auvo::getHttpClient()` devolve o cliente HTTP do Laravel já autenticado.

### Particularidades da API

- `tickets()` exige `period()` ou `updatedBetween()`; `quotations()` exige `requestedBetween()` ou `updatedBetween()`; `satisfactionSurveys()` exige `taskIds()`.
- Algumas rotas, como `taskTypes()` e `productCategories()`, informam total zero mesmo com resultados. `getAll()`, `count()` e `paginate()` já tratam isso.
- Listagem sem resultado responde HTTP 404. `get()` lança `NotFoundException`; os demais métodos devolvem vazio.

## Webhooks

```php
use Jcf\Auvo\Enums\{WebhookAction, WebhookEntity};

Auvo::webhooks()->register(WebhookEntity::Task, WebhookAction::Updated, route('webhooks.auvo'));
```

## Erros

Toda exceção do pacote herda de `AuvoException`:

| Exceção | Quando |
| --- | --- |
| `AuthenticationException` | Credenciais recusadas ou acesso negado |
| `NotFoundException` | Registro inexistente ou busca sem resultado |
| `ValidationException` | Dados recusados pela API |
| `RateLimitException` | Limite de requisições excedido |
| `ConnectionException` | Falha de rede ou tempo esgotado |

```php
use Jcf\Auvo\Exceptions\ValidationException;

try {
    Auvo::receivables()->create($dados);
} catch (ValidationException $e) {
    $e->errorCode();  // 2023
    $e->errors();     // [['target' => 'customerId', 'errors' => ['Customer not found'], ...]]
    $e->response();   // resposta HTTP completa
}
```

A mensagem da exceção traz só os textos de erro da API. O corpo completo fica em `response()`: evite registrá-lo em log, porque pode ter dado pessoal.

## Limite de requisições

A Auvo aceita 400 requisições por minuto por IP. O pacote conta os envios no cache da aplicação, somando todos os workers, e segura os excedentes em comandos e filas. Requisição web não fica presa: acima do teto, recebe a `RateLimitException` na hora, sem chegar à API.

A soma entre workers depende de um cache compartilhado, como Redis ou banco de dados.

Se outra aplicação usa o mesmo IP, reduza `AUVO_REQUESTS_PER_MINUTE`.

## Configuração

| Variável | Padrão | Efeito |
| --- | --- | --- |
| `AUVO_TIMEOUT` | `30` | Tempo máximo da resposta, em segundos |
| `AUVO_CONNECT_TIMEOUT` | `5` | Tempo máximo para conectar, em segundos |
| `AUVO_RETRY` | `3` | Tentativas por leitura |
| `AUVO_RETRY_DELAY` | `250` | Espera base entre tentativas, em milissegundos |
| `AUVO_REQUESTS_PER_MINUTE` | `380` | Teto de envios por minuto. Zero desliga |
| `AUVO_RATE_LIMIT_WAIT` | `60` | Espera após o limite, em segundos |
| `AUVO_CONCURRENCY` | `4` | Páginas buscadas ao mesmo tempo |
| `AUVO_LOG_REQUESTS` | `false` | Registra os envios, sem token nem dado pessoal |
| `AUVO_API_BASE_URL` | `https://api.auvo.com.br/v2` | Endereço da API |

Para publicar o arquivo de configuração:

```bash
php artisan vendor:publish --tag=auvo-config
```

## Testes na sua aplicação

O pacote usa o cliente HTTP do Laravel, então `Http::fake()` funciona:

```php
Http::fake([
    'api.auvo.com.br/v2/login/' => Http::response(['result' => ['authenticated' => true, 'accessToken' => 'teste']]),
    'api.auvo.com.br/v2/tasks*' => Http::response(['result' => ['entityList' => [['taskID' => 1]]]]),
]);
```

## Desenvolvimento

```bash
composer test      # PHPUnit
composer analyse   # PHPStan, nível 8
composer format    # Pint
```

O contrato oficial usado nos testes fica em `tests/Fixtures/official-contract.json`.

## Licença

MIT. Criado por [Jota Furtado](https://github.com/jotafurtado).
