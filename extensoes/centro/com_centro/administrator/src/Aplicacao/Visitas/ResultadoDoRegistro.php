<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;

/** Salvo (com o ID e os conflitos aceitos), barrado por conflito ainda não confirmado, ou inválido. */
final readonly class ResultadoDoRegistro
{
    /**
     * @param list<Visita> $conflitos
     * @param array<string, string> $erros mensagem por nome de campo
     */
    private function __construct(public ?int $id, public array $conflitos, public array $erros)
    {
    }

    /** @param list<Visita> $conflitosAceitos */
    public static function salvo(int $id, array $conflitosAceitos): self
    {
        return new self($id, $conflitosAceitos, []);
    }

    /** @param list<Visita> $conflitos */
    public static function conflito(array $conflitos): self
    {
        return new self(null, $conflitos, []);
    }

    /** @param array<string, string> $erros */
    public static function invalido(array $erros): self
    {
        return new self(null, [], $erros);
    }

    public function foiSalvo(): bool
    {
        return $this->id !== null;
    }

    public function esperaConfirmacao(): bool
    {
        return $this->id === null && $this->conflitos !== [];
    }
}
