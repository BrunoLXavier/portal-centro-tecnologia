<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Acesso;

use DateInterval;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;

/**
 * RN-93: apaga o CPF, o resumo da busca e os arquivos dos pedidos encerrados (acesso liberado ou não atendido) há
 * mais dias que o prazo das opções. Sem prazo, não apaga nada. Rodar de novo no mesmo dia não apaga mais nada.
 */
final class ApagarDadosVencidos
{
    public function __construct(
        private readonly RepositorioDeAcessos $repositorio,
        private readonly ArquivosDoAcesso $arquivos,
        private readonly Relogio $relogio,
    ) {
    }

    /** @return int quantos pedidos tiveram os dados apagados */
    public function executar(?int $dias): int
    {
        if ($dias === null || $dias < 1) {
            return 0;
        }
        $agora = $this->relogio->agora();
        $limite = $agora->sub(new DateInterval("P{$dias}D"));
        $vencidos = $this->repositorio->vencidos($limite);
        foreach ($vencidos as $numero) {
            foreach ($this->repositorio->apagarDados($numero, $agora) as $arquivo) {
                $this->arquivos->apagarDoDisco($arquivo);
            }
        }

        return count($vencidos);
    }
}
