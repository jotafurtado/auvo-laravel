<?php

namespace Jcf\Auvo\Exceptions;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Str;
use Jcf\Auvo\Http\RetryPolicy;
use RuntimeException;
use Throwable;

/**
 * Exceção base do pacote. Todas as outras herdam dela, então
 * `catch (AuvoException $e)` cobre qualquer falha da integração.
 *
 * @phpstan-consistent-constructor
 */
class AuvoException extends RuntimeException
{
    protected ?Response $response = null;

    public function __construct(string $message = '', int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    /**
     * Cria a exceção específica para uma resposta de erro da API.
     */
    public static function fromResponse(Response $response, string $method, string $uri): self
    {
        $status = $response->status();

        [$class, $reason] = match (true) {
            RetryPolicy::isRateLimited($response->toPsrResponse()) => [RateLimitException::class, 'Limite de 400 requisições por minuto excedido na API Auvo'],
            $status === 401, $status === 403 => [AuthenticationException::class, 'Acesso recusado pela API Auvo'],
            $status === 404 => [NotFoundException::class, 'Recurso não encontrado na API Auvo'],
            $status === 400, $status === 409, $status === 422 => [ValidationException::class, 'Requisição recusada pela API Auvo'],
            default => [self::class, 'Falha na API Auvo'],
        };

        $exception = new $class('', $status);
        $exception->response = $response;
        $exception->message = rtrim("{$reason} (HTTP {$status} em {$method} {$uri}). {$exception->summary()}");

        return $exception;
    }

    /**
     * Resposta HTTP que originou o erro, quando houver.
     */
    public function response(): ?Response
    {
        return $this->response;
    }

    /**
     * Erros devolvidos pela API, sempre como lista.
     *
     * A Auvo responde ora com um objeto, ora com uma lista de objetos
     * `{message, target, errorCode, errors}`.
     *
     * @return list<array<string, mixed>>
     */
    public function errors(): array
    {
        $body = $this->response?->json();

        if (! is_array($body) || $body === []) {
            return [];
        }

        return array_is_list($body) ? array_values(array_filter($body, 'is_array')) : [$body];
    }

    /**
     * Primeiro `errorCode` informado pela API. Prefira-o ao texto da mensagem.
     */
    public function errorCode(): ?int
    {
        foreach ($this->errors() as $error) {
            if (is_numeric($error['errorCode'] ?? null)) {
                return (int) $error['errorCode'];
            }
        }

        return null;
    }

    /**
     * Textos de erro informados pela API. O corpo bruto fica só em `response()`,
     * porque a mensagem costuma ir para o log e o corpo pode ter dado pessoal.
     */
    private function summary(): string
    {
        $messages = [];

        foreach ($this->errors() as $error) {
            $details = array_filter((array) ($error['errors'] ?? []), 'is_string');
            $text = $details !== [] ? implode(' ', $details) : ($error['message'] ?? $error['Message'] ?? $error['error'] ?? null);

            if (is_string($text)) {
                $target = $error['target'] ?? null;
                $messages[] = is_string($target) && $target !== '' ? "{$target}: {$text}" : $text;
            }
        }

        return Str::limit(implode(' | ', $messages), 500);
    }
}
