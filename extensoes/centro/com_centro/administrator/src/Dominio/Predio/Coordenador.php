<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Predio;

/** RN-42: quem coordena uma unidade; uma unidade pode ter vários. */
final readonly class Coordenador
{
    public function __construct(
        public int $unidadeId,
        public string $nome,
        public string $email,
        public string $ramal,
    ) {
    }

    /** RN-43: o ramal só aparece para quem entrou; nome e e-mail institucional, para todos. */
    public function paraQuem(bool $entrou): self
    {
        return $entrou ? $this : new self($this->unidadeId, $this->nome, $this->email, '');
    }
}
