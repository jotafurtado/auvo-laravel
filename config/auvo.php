<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Credenciais
    |--------------------------------------------------------------------------
    |
    | Chave e token da API, disponíveis em Menu > Integração na sua conta:
    | https://app.auvo.com.br/integracao
    |
    */

    'api_key' => env('AUVO_API_KEY'),

    'api_token' => env('AUVO_API_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | URL Base
    |--------------------------------------------------------------------------
    */

    'base_uri' => env('AUVO_API_BASE_URL', 'https://api.auvo.com.br/v2'),

    /*
    |--------------------------------------------------------------------------
    | Tempo Limite
    |--------------------------------------------------------------------------
    |
    | Em segundos, para a resposta e para abrir a conexão. Uma página com 100
    | tarefas completas passa de 1 MB e costuma levar cerca de 5 segundos.
    |
    */

    'timeout' => env('AUVO_TIMEOUT', 30),

    'connect_timeout' => env('AUVO_CONNECT_TIMEOUT', 5),

    /*
    |--------------------------------------------------------------------------
    | Repetição
    |--------------------------------------------------------------------------
    |
    | Total de tentativas em falha de conexão ou erro 5xx, e espera base em
    | milissegundos, dobrada a cada tentativa. Só vale para leitura: escrita
    | nunca é repetida, para não duplicar tarefas.
    |
    */

    'retry' => env('AUVO_RETRY', 3),

    'retry_delay' => env('AUVO_RETRY_DELAY', 250),

    /*
    |--------------------------------------------------------------------------
    | Limite de Requisições
    |--------------------------------------------------------------------------
    |
    | A Auvo aceita 400 requisições por minuto por IP. O pacote conta os envios
    | no cache da aplicação, que deve ser compartilhado entre os workers. Acima
    | do teto, comandos e filas esperam a próxima vaga, e requisições web
    | recebem a RateLimitException na hora. Zero desliga o controle.
    |
    | Se outra aplicação usa o mesmo IP, reduza o valor.
    |
    | Se mesmo assim a API recusar por limite, comandos e filas esperam
    | `rate_limit_wait` segundos antes de repetir a leitura.
    |
    */

    'requests_per_minute' => env('AUVO_REQUESTS_PER_MINUTE', 380),

    'rate_limit_wait' => env('AUVO_RATE_LIMIT_WAIT', 60),

    /*
    |--------------------------------------------------------------------------
    | Paralelismo
    |--------------------------------------------------------------------------
    |
    | Quantas páginas buscar ao mesmo tempo em getAll(), lazy() e eachPage().
    | A Auvo recomenda no máximo 4. Use 1 para ler uma página por vez.
    |
    */

    'concurrency' => env('AUVO_CONCURRENCY', 4),

    /*
    |--------------------------------------------------------------------------
    | Log de Requisições
    |--------------------------------------------------------------------------
    |
    | Registra método, rota, nomes dos filtros, status e duração. Token, corpo
    | e valores de filtro ficam de fora, porque podem ter dado pessoal.
    |
    */

    'log_requests' => env('AUVO_LOG_REQUESTS', false),

];
