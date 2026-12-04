<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Predio;

use Firjan\Component\Centro\Administrator\Dominio\Predio\Coordenador;
use Firjan\Component\Centro\Administrator\Dominio\Predio\Unidade;

/** Uma unidade do bloco "Quem está no prédio", com os coordenadores que a pessoa pode ver. */
final readonly class UnidadeNaTela
{
    /** @param list<Coordenador> $coordenadores */
    public function __construct(public Unidade $unidade, public array $coordenadores)
    {
    }
}
