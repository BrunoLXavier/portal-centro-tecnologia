<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Predio;

use Firjan\Component\Centro\Administrator\Dominio\Predio\Coordenador;
use Firjan\Component\Centro\Administrator\Dominio\Predio\Unidade;

/**
 * Uma unidade do bloco "Fale com as nossas equipes": as coordenações, cada uma com os gestores (RN-141), e os gestores
 * sem coordenação, que a pessoa pode ver.
 */
final readonly class UnidadeNaTela
{
    /**
     * @param list<Coordenador> $coordenadores os gestores sem coordenação
     * @param list<array{id: int, nome: string, gestores: list<Coordenador>}> $coordenacoes
     */
    public function __construct(public Unidade $unidade, public array $coordenadores, public array $coordenacoes = [])
    {
    }
}
