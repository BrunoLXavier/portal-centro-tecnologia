<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

/**
 * Enviado (com os conflitos aceitos), barrado por conflito com visita aprovada ainda não confirmado,
 * bloqueado pelo limite de envios, ou inválido. Os conflitos são só VisitaPublica (RN-18).
 */
final readonly class ResultadoDoPedido
{
    private const ENVIADO = 'enviado';
    private const CONFLITO = 'conflito';
    private const BLOQUEADO = 'bloqueado';
    private const INVALIDO = 'invalido';

    /**
     * @param list<VisitaPublica> $conflitos
     * @param array<string, string> $erros mensagem por nome de campo
     */
    private function __construct(
        private string $situacao,
        public ?int $id,
        public array $conflitos,
        public array $erros,
    ) {
    }

    /**
     * @param ?int $id nulo quando o envio caiu na armadilha e foi descartado em silêncio (RN-23)
     * @param list<VisitaPublica> $conflitosAceitos
     */
    public static function enviado(?int $id, array $conflitosAceitos): self
    {
        return new self(self::ENVIADO, $id, $conflitosAceitos, []);
    }

    /** @param list<VisitaPublica> $conflitos */
    public static function conflito(array $conflitos): self
    {
        return new self(self::CONFLITO, null, $conflitos, []);
    }

    public static function bloqueado(): self
    {
        return new self(self::BLOQUEADO, null, [], []);
    }

    /** @param array<string, string> $erros */
    public static function invalido(array $erros): self
    {
        return new self(self::INVALIDO, null, [], $erros);
    }

    public function foiEnviado(): bool
    {
        return $this->situacao === self::ENVIADO;
    }

    public function esperaConfirmacao(): bool
    {
        return $this->situacao === self::CONFLITO;
    }

    public function foiBloqueado(): bool
    {
        return $this->situacao === self::BLOQUEADO;
    }
}
