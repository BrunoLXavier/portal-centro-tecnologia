<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Noticias;

/** Notícia enviada, bloqueada pelo limite de envios (RN-38) ou inválida, com a mensagem de cada campo. */
final readonly class ResultadoDoEnvio
{
    private const ENVIADO = 'enviado';
    private const BLOQUEADO = 'bloqueado';
    private const INVALIDO = 'invalido';

    /** @param array<string, string> $erros mensagem por nome de campo */
    private function __construct(private string $situacao, public ?int $id, public array $erros)
    {
    }

    public static function enviado(?int $id): self
    {
        return new self(self::ENVIADO, $id, []);
    }

    public static function bloqueado(): self
    {
        return new self(self::BLOQUEADO, null, []);
    }

    /** @param array<string, string> $erros */
    public static function invalido(array $erros): self
    {
        return new self(self::INVALIDO, null, $erros);
    }

    public function foiEnviado(): bool
    {
        return $this->situacao === self::ENVIADO;
    }

    public function foiBloqueado(): bool
    {
        return $this->situacao === self::BLOQUEADO;
    }
}
