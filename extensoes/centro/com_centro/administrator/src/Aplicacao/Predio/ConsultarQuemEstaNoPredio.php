<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Predio;

use Firjan\Component\Centro\Administrator\Dominio\Predio\Coordenador;
use Firjan\Component\Centro\Administrator\Dominio\Predio\Unidade;

/**
 * Bloco "Fale com as nossas equipes" (6.5, RN-141): cada unidade publicada com as coordenações e os gestores de cada
 * uma; os gestores sem coordenação ficam à parte. Ramal só para quem entrou.
 */
final class ConsultarQuemEstaNoPredio
{
    public function __construct(private readonly RepositorioDoPredio $repositorio)
    {
    }

    /** @return list<UnidadeNaTela> */
    public function executar(bool $entrou): array
    {
        $gestores = [];
        foreach ($this->repositorio->coordenadores() as $coordenador) {
            $gestores[$coordenador->id] = $coordenador->paraQuem($entrou);
        }
        $coordenacoes = [];
        $comCoordenacao = [];
        foreach ($this->repositorio->coordenacoes() as $coordenacao) {
            // Coordenação sem unidade não aparece: os gestores dela seguem no fim do cartão da unidade deles.
            if ($coordenacao->unidadeId === null) {
                continue;
            }
            $dela = array_values(array_filter(array_map(
                static fn (int $id): ?Coordenador => $gestores[$id] ?? null,
                $coordenacao->gestores
            )));
            $coordenacoes[$coordenacao->unidadeId][] = [
                'id' => $coordenacao->id,
                'nome' => $coordenacao->nome,
                'gestores' => $dela,
            ];
            array_push($comCoordenacao, ...$coordenacao->gestores);
        }

        return array_map(
            static fn (Unidade $unidade): UnidadeNaTela => new UnidadeNaTela(
                $unidade,
                array_values(array_filter(
                    $gestores,
                    static fn (Coordenador $gestor): bool => $gestor->unidadeId === $unidade->id
                        && !in_array($gestor->id, $comCoordenacao, true)
                )),
                $coordenacoes[$unidade->id] ?? []
            ),
            $this->repositorio->unidadesPublicadas()
        );
    }
}
