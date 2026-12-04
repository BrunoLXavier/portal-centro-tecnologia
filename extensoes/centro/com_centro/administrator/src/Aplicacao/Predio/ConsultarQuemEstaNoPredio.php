<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Predio;

use Firjan\Component\Centro\Administrator\Dominio\Predio\Coordenador;

/** Bloco "Quem está no prédio" (6.5): cada unidade publicada com os coordenadores; ramal só para quem entrou. */
final class ConsultarQuemEstaNoPredio
{
    public function __construct(private readonly RepositorioDoPredio $repositorio)
    {
    }

    /** @return list<UnidadeNaTela> */
    public function executar(bool $entrou): array
    {
        $porUnidade = [];
        foreach ($this->repositorio->coordenadores() as $coordenador) {
            $porUnidade[$coordenador->unidadeId][] = $coordenador->paraQuem($entrou);
        }

        return array_map(
            static fn ($unidade): UnidadeNaTela => new UnidadeNaTela($unidade, $porUnidade[$unidade->id] ?? []),
            $this->repositorio->unidadesPublicadas()
        );
    }
}
