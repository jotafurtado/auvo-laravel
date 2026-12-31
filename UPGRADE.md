# Migração da 1.x para a 2.0

Quem só usa `tasks()`, `customers()->first()`, `taskTypes()`, `questionnaires()` e as exceções não precisa mudar nada.

## Filtros que passaram a funcionar

A API da Auvo ignora filtro com nome desconhecido e devolve a base inteira, sem erro. Estes métodos enviavam o nome errado, então o resultado agora será menor, e correto:

- `tasks()->userId()`
- `customers()->name()` e `customers()->document()`
- `teams()->name()`
- `tasks()->scheduled()` e `tasks()->completed()`, que antes davam erro 500

Se a sua aplicação filtrava o resultado depois por conta própria, esse trecho pode sair.

## Filtros removidos

Não existem na API e nunca filtraram nada:

| Removido | Alternativa |
| --- | --- |
| `users()->availableForTasks()`, `email()`, `login()` | `users()->lazy()->where(...)` |
| `customers()->email()` | `customers()->document()`, `name()` ou `externalId()` |
| `teams()->active()`, `managerId()` | `teams()->lazy()->filter(...)` |

## Situação das tarefas

`tasks()->status()` recebe `TaskStatusFilter` ou o número da API, e não mais texto:

```php
use Jcf\Auvo\Enums\TaskStatusFilter;

Auvo::tasks()->status(TaskStatusFilter::WithPendency)->get();
```

## Escritas

- Nada é repetido após falha de rede ou erro 5xx. Só o HTTP 401 de token vencido, que a API não processa, é reenviado uma vez. Trate a `ConnectionException` e confira por `externalId` antes de reenviar, ou use `upsert()`.
- `update()` converte o array de campos para JSON Patch. Se você já enviava a lista de operações, nada muda.
- `delete()` não recebe mais dados.

## Buscas sem resultado

A API responde HTTP 404 quando a listagem não encontra nada. `getAll()`, `eachPage()` e `allPages()` lançavam `NotFoundException` nesse caso e agora devolvem vazio. Se você capturava a exceção para tratar "nenhum registro", confira o total devolvido.

`get()` e `first()` continuam lançando a exceção.

Se a API deixar de devolver uma página no meio da leitura, `getAll()` e `eachPage()` lançam `AuvoException` em vez de entregar um resultado incompleto.

## Exceções

Todas herdam de `AuvoException`. Se você captura `AuvoException` antes das específicas, inverta a ordem dos blocos `catch`.

A mensagem não traz mais o corpo da resposta. Use `errors()`, `errorCode()` ou `response()`.

Falha de rede agora lança `Jcf\Auvo\Exceptions\ConnectionException`, e não a do Laravel.

## Configuração

Um `config/auvo.php` publicado na 1.x continua válido; as chaves novas usam o padrão. Para ver todas, publique de novo com `--force`.

## Classes estendidas

`QueryBuilder` recebe o `Jcf\Auvo\Http\Client` no construtor, e não mais o `PendingRequest`. Os construtores de `Client` e `AuthManager` também mudaram.
