<?php

namespace App\Exceptions;

use Illuminate\Http\Client\Response;
use RuntimeException;

/**
 * Falha na API de telemedicina (TD Saúde). Traz o status HTTP e o código de
 * erro da API (ex.: ADESAO_ATIVA_EXISTENTE) para quem precisa decidir o que fazer.
 */
class TelemedicinaException extends RuntimeException
{
    public const ADESAO_ATIVA_EXISTENTE = 'ADESAO_ATIVA_EXISTENTE';

    public function __construct(
        string $message,
        public readonly ?int $status = null,
        public readonly ?string $codigo = null,
        public readonly ?array $body = null,
    ) {
        parent::__construct($message);
    }

    public static function naoConfigurada(): self
    {
        return new self('Telemedicina (TD Saúde): TELEMEDICINA_BASE_URL/TELEMEDICINA_API_KEY não configurados.');
    }

    public static function conexao(string $detalhe): self
    {
        return new self('Telemedicina (TD Saúde): falha de conexão — '.$detalhe);
    }

    public static function resposta(string $method, string $uri, Response $response): self
    {
        $json = $response->json();
        $json = is_array($json) ? $json : null;

        $erro = data_get($json, 'error');
        $codigo = data_get($json, 'code') ?? data_get($json, 'error.code') ?? (is_string($erro) ? $erro : null);
        $mensagem = data_get($json, 'message') ?? data_get($json, 'error.message') ?? mb_substr($response->body(), 0, 300);

        return new self(
            sprintf('Telemedicina (TD Saúde): %s %s → %d%s — %s', $method, $uri, $response->status(), $codigo ? " {$codigo}" : '', $mensagem),
            $response->status(),
            is_string($codigo) ? $codigo : null,
            $json,
        );
    }

    public function conflito(): bool
    {
        return $this->status === 409;
    }

    public function adesaoAtivaExistente(): bool
    {
        return $this->conflito() && $this->codigo === self::ADESAO_ATIVA_EXISTENTE;
    }
}
