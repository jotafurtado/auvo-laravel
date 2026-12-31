<?php

namespace Jcf\Auvo\Exceptions;

/**
 * Limite de 400 requisições por minuto excedido (HTTP 429, ou 403 com "Rate limit").
 */
class RateLimitException extends AuvoException {}
