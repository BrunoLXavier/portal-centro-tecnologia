<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Administrativo;

use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\ApagarValoresDoPedido;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\FimDoPedido;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\EstadoAdministrativo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\MudancaDeEstadoDoAdministrativo;
use InvalidArgumentException;

/** RN-110: o Financeiro ou a Administração mudam o estado; "aguardando correção" e "não atendido" exigem o texto. */
final class MudarEstadoDoAdministrativo
{
    public function __construct(
        private readonly RepositorioDeAdministrativos $repositorio,
        private readonly Relogio $relogio,
        private readonly ?ApagarValoresDoPedido $apagarValores = null,
    ) {
    }

    /** @return ?string a mensagem para quem tentou, quando a mudança não vale */
    public function executar(int $numero, string $estado, string $texto): ?string
    {
        $destino = EstadoAdministrativo::tryFrom($estado);
        if ($destino === null || $numero <= 0) {
            return 'Escolha um dos estados.';
        }
        try {
            $mudanca = MudancaDeEstadoDoAdministrativo::para($destino, $texto);
        } catch (InvalidArgumentException $erro) {
            return $erro->getMessage();
        }
        $this->repositorio->mudarEstado($numero, $mudanca, $this->relogio->agora());
        $this->apagarValores?->executar(FimDoPedido::ADMINISTRATIVO, $numero, $destino->value);

        return null;
    }
}
