<?php

namespace Jcf\Auvo\Auth;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException as HttpConnectionException;
use Illuminate\Support\Facades\Http;
use Jcf\Auvo\Exceptions\AuthenticationException;
use Jcf\Auvo\Exceptions\AuvoException;
use Jcf\Auvo\Exceptions\ConnectionException;
use Jcf\Auvo\Http\Middleware\Throttle;
use Jcf\Auvo\Http\RetryPolicy;
use Jcf\Auvo\Models\Token;
use SensitiveParameter;

class AuthManager
{
    /**
     * O token vale 30 minutos; a Auvo recomenda renovar 2 minutos antes.
     */
    protected const TOKEN_LIFETIME_IN_MINUTES = 28;

    protected ?Token $token = null;

    protected ?CarbonImmutable $renewsAt = null;

    public function __construct(
        protected string $baseUri,
        #[SensitiveParameter] protected string $apiKey,
        #[SensitiveParameter] protected string $apiToken,
        protected int $timeout = 30,
        protected int $connectTimeout = 5,
        protected RetryPolicy $retryPolicy = new RetryPolicy,
        protected ?Throttle $throttle = null,
    ) {}

    /**
     * Faz login e guarda o token para os próximos envios.
     *
     * @throws AuthenticationException|AuvoException
     */
    public function signIn(): Token
    {
        // O login não altera dados, então é o único POST que pode ser repetido.
        $request = Http::baseUrl($this->baseUri)
            ->timeout($this->timeout)
            ->connectTimeout($this->connectTimeout)
            ->acceptJson()
            ->withMiddleware($this->retryPolicy->middleware(['POST']));

        if ($this->throttle !== null) {
            $request->withMiddleware($this->throttle);
        }

        try {
            $response = $request->post('/login/', [
                'apiKey' => $this->apiKey,
                'apiToken' => $this->apiToken,
            ]);
        } catch (HttpConnectionException $exception) {
            throw new ConnectionException("Não foi possível conectar à API Auvo: {$exception->getMessage()}", 0, $exception);
        }

        if (in_array($response->status(), [400, 401, 404], true)) {
            throw new AuthenticationException(
                'Não foi possível autenticar. Verifique as credenciais (API Key e API Token).',
                $response->status(),
            );
        }

        if ($response->failed()) {
            throw AuvoException::fromResponse($response, 'POST', '/login');
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new AuvoException('Resposta inválida da API Auvo no login.');
        }

        $token = Token::fromArray($data);

        if (! $token->authenticated) {
            throw new AuthenticationException("Autenticação falhou: {$token->message}", 401);
        }

        // A validade conta pelo relógio local: `expiration` chega sem fuso e diverge de `created`.
        $this->renewsAt = CarbonImmutable::now()->addMinutes(self::TOKEN_LIFETIME_IN_MINUTES);

        return $this->token = $token;
    }

    /**
     * A API Auvo não suporta refresh token.
     * É necessário fazer login novamente quando o token expirar.
     *
     * @throws AuvoException
     */
    public function refreshToken(): never
    {
        throw new AuvoException(
            'A API Auvo não suporta refresh token. O token tem validade de 30 minutos. '.
            'Após expiração, é necessário fazer login novamente com signIn().',
        );
    }

    /**
     * Obtém o token atual, sem renovar.
     */
    public function getToken(): ?Token
    {
        return $this->token;
    }

    /**
     * Define o token manualmente. A validade passa a ser a do campo `expiration`.
     */
    public function setToken(Token $token): void
    {
        $this->token = $token;
        $this->renewsAt = null;
    }

    /**
     * Obtém um token válido, fazendo login se necessário.
     *
     * @throws AuthenticationException|AuvoException
     */
    public function getValidToken(): Token
    {
        if ($this->token === null || $this->shouldRenew($this->token)) {
            return $this->signIn();
        }

        return $this->token;
    }

    /**
     * Obtém o access token válido, fazendo login se necessário.
     *
     * @throws AuthenticationException|AuvoException
     */
    public function getAccessToken(): string
    {
        return $this->getValidToken()->accessToken
            ?? throw new AuvoException('Access token não disponível após autenticação.');
    }

    /**
     * Troca um token recusado pela API.
     *
     * Em envios paralelos, só o primeiro 401 faz login; os demais aproveitam o token novo.
     *
     * @throws AuthenticationException|AuvoException
     */
    public function renew(#[SensitiveParameter] string $rejectedToken): string
    {
        if ($this->token?->accessToken === $rejectedToken) {
            $this->token = null;
        }

        return $this->getAccessToken();
    }

    protected function shouldRenew(Token $token): bool
    {
        return $this->renewsAt?->isPast() ?? $token->isExpired();
    }
}
