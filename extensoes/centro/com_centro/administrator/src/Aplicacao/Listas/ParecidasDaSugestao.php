<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Listas;

use Firjan\Component\Centro\Administrator\Dominio\Listas\NomeParecido;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Sugestao;

/** Tela de sugestões (RN-04, 4B): as opções ativas da mesma lista com nome parecido com o texto de cada sugestão. */
final class ParecidasDaSugestao
{
    public function __construct(private readonly RepositorioDeOpcoes $repositorio)
    {
    }

    /**
     * @param list<Sugestao> $sugestoes
     * @return array<int, list<Opcao>> as parecidas, por id da sugestão
     */
    public function executar(array $sugestoes): array
    {
        $ativas = [];
        $parecidas = [];
        foreach ($sugestoes as $sugestao) {
            $ativas[$sugestao->lista->value] ??= $this->repositorio->ativas($sugestao->lista);
            $parecidas[$sugestao->id] = array_values(array_filter(
                $ativas[$sugestao->lista->value],
                static fn (Opcao $opcao): bool => NomeParecido::entre($sugestao->texto, $opcao->nome)
            ));
        }

        return $parecidas;
    }
}
