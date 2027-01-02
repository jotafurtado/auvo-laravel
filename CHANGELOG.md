# Changelog

Todas as mudanças notáveis neste projeto serão documentadas neste arquivo.

O formato é baseado em [Keep a Changelog](https://keepachangelog.com/pt-BR/1.0.0/),
e este projeto adere ao [Semantic Versioning](https://semver.org/lang/pt-BR/).

## [Unreleased]

## [2.0.1] - 2027-01-02

### Adicionado
- Suporte ao Guzzle 8, mantendo o Guzzle 7. O Composer escolhe a versão conforme o projeto.

## [2.0.0] - 2026-12-31

Cobre todos os recursos do [OpenAPI oficial](https://developer.auvo.com.br/openapi/api-reference) da Auvo. Veja como migrar em [UPGRADE.md](UPGRADE.md).

### Adicionado
- 25 recursos novos: grupos de clientes, chamados, ordens de serviço, equipamentos, produtos, serviços, GPS, webhooks, despesas, orçamentos, faturas, contas a pagar e a receber, entre outros. `Auvo::resource()` atende rotas ainda não cobertas.
- `upsert()`, anexos, respostas de questionário e os produtos, serviços e custos de uma tarefa.
- `lazy()`, `eachPage()`, `paginate()`, `count()`, `exists()`, `when()`, `unless()`, `tap()` e macros em todas as consultas.
- Leitura de páginas em paralelo, configurável em `AUVO_CONCURRENCY`.
- Controle do limite de 400 requisições por minuto, somando todos os workers da aplicação.
- Enums para situação, prioridade, tipo de usuário, webhooks e contas.
- `errors()`, `errorCode()` e `response()` nas exceções, e `ConnectionException` para falha de rede.
- Injeção do cliente pela classe `Jcf\Auvo\Http\Client`.
- Teste que compara filtros e verbos do pacote com o contrato oficial.
- Suporte ao Laravel 13.

### Alterado
- O login só acontece no primeiro envio, e não mais ao resolver o cliente.
- As conexões com a API são reaproveitadas entre requisições.
- `update()` envia JSON Patch, formato exigido pela API, e usa PUT nos recursos sem PATCH.
- Todas as exceções herdam de `AuvoException`, e a mensagem não inclui mais o corpo da resposta.
- `AUVO_TIMEOUT` passa de 20 para 30 segundos.
- `AUVO_LOG_REQUESTS` registra rota, nomes dos filtros, status e duração, sem token nem dado pessoal.

### Removido
- `users()->availableForTasks()`, `email()` e `login()`, `customers()->email()`, `teams()->active()` e `managerId()`: a API não tem esses filtros e devolvia a base inteira.
- `update()` e `delete()` nos recursos em que a API não oferece a operação.
- Cópia da documentação antiga em `docs/api`, substituída pelo [portal oficial](https://developer.auvo.com.br).

### Corrigido
- Escrita repetida em falha de rede ou erro 5xx, que podia duplicar tarefas. Só leituras são repetidas.
- Filtros com nome errado, ignorados pela API sem aviso: `tasks()->userId()`, `customers()->name()`, `customers()->document()` e `teams()->name()`.
- `tasks()->scheduled()` e `completed()`, que causavam erro 500 na API.
- `getAll()` em usuários, clientes e equipes, que falhava por falta do método `page()`.
- Token vencido em filas e servidores que rodam por mais de 30 minutos.
- Limite de requisições sinalizado com HTTP 403, que não era aguardado.
- Busca sem resultado (HTTP 404) em `getAll()` agora devolve uma Collection vazia.
- Tratamento de falha de autenticação no `AuthManager`, que deixava escapar a `RequestException`.

## [1.0.0] - 2024-11-27

### Adicionado
- Integração inicial com API Auvo v2
- Autenticação JWT com API Key e API Token
- Renovação automática de tokens (novo login após expiração de 30 minutos)
- Query Builder base abstrato com suporte completo a CRUD
- Query Builder para Users com métodos específicos:
  - `porTipo()` - Filtrar por tipo de usuário
  - `disponiveis()` - Filtrar usuários disponíveis
  - `comEmail()` - Filtrar por email
  - `comLogin()` - Filtrar por login
- Query Builder para Tasks com métodos específicos:
  - `porPeriodo()` - Filtrar por período
  - `porUsuario()` - Filtrar por usuário
  - `porCliente()` - Filtrar por cliente
  - `porStatus()` - Filtrar por status
  - `porEquipe()` - Filtrar por equipe
  - `agendadas()` - Filtrar tarefas agendadas
  - `concluidas()` - Filtrar tarefas concluídas
  - `porTipo()` - Filtrar por tipo de tarefa
- Query Builder para Customers com métodos específicos:
  - `porSegmento()` - Filtrar por segmento
  - `porGrupo()` - Filtrar por grupo
  - `ativos()` - Filtrar clientes ativos
  - `comEmail()` - Filtrar por email
  - `porCnpjCpf()` - Filtrar por documento
  - `porNome()` - Filtrar por nome
- Query Builder para Teams com métodos específicos:
  - `ativas()` - Filtrar equipes ativas
  - `porLider()` - Filtrar por líder
  - `porNome()` - Filtrar por nome
- Tratamento específico de rate limit (400 req/min)
- Exceções específicas:
  - `AuvoException` - Erro genérico
  - `AuthenticationException` - Erro de autenticação
  - `NotFoundException` - Recurso não encontrado
  - `ValidationException` - Erro de validação
  - `RateLimitException` - Rate limit excedido
- Facade Auvo para acesso simplificado
- Service Provider com auto-discovery
- Configuração via variáveis de ambiente
- Logs opcionais de requisições
- Testes unitários completos (Token, AuthManager)
- Testes de feature completos (Client, QueryBuilders)
- Documentação completa em português

### Características Técnicas
- PHP 8.1+ com strict types
- Constructor property promotion
- Match expressions
- Suporte a Laravel 10, 11 e 12
- PSR-4 autoloading
- Orchestra Testbench para testes
- PHPUnit 10

[Unreleased]: https://github.com/jotafurtado/auvo-laravel/compare/v2.0.1...HEAD
[2.0.1]: https://github.com/jotafurtado/auvo-laravel/compare/v2.0.0...v2.0.1
[2.0.0]: https://github.com/jotafurtado/auvo-laravel/compare/v1.0.0...v2.0.0
[1.0.0]: https://github.com/jotafurtado/auvo-laravel/releases/tag/v1.0.0
