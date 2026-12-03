<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;

\defined('_JEXEC') or die;

/** Garante opções nas listas sem duplicar nem mexer nas que a administração já alterou. */
trait ComListasDeOpcoes
{
    /** @param array<string, list<array{string, ?string}>> $opcoesPorLista nome e complemento de cada opção */
    private function garantirOpcoes(array $opcoesPorLista): void
    {
        $repositorio = CentroComponent::instancia()->repositorioDeOpcoes();
        foreach ($opcoesPorLista as $valorDaLista => $opcoes) {
            $lista = Lista::from($valorDaLista);
            $existentes = array_map(static fn (Opcao $opcao): string => $opcao->nome, $repositorio->todas($lista));
            foreach ($opcoes as [$nome, $complemento]) {
                if (!in_array($nome, $existentes, true)) {
                    $repositorio->salvar(new Opcao(null, $lista, $nome, $complemento, 0, true));
                }
            }
        }
    }
}
