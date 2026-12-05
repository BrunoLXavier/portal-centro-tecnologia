<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Predio;

use Firjan\Component\Centro\Administrator\Dominio\Formatos\TextoDeBusca;

/** Busca e filtros da página Contatos (RN-143); o bloco da página inicial pede só os em destaque (RN-142). */
final readonly class FiltroDeContatos
{
    public string $termo;

    public function __construct(
        string $busca = '',
        public ?int $unidadeId = null,
        public ?int $coordenacaoId = null,
        public bool $soDestaque = false,
    ) {
        $this->termo = TextoDeBusca::de($busca);
    }

    public static function soDestaque(): self
    {
        return new self('', null, null, true);
    }
}
