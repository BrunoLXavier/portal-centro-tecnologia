<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Acesso;

use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\ApagarValoresDoPedido;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\FimDoPedido;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;
use Firjan\Component\Centro\Administrator\Dominio\Acesso\EstadoAcesso;
use Firjan\Component\Centro\Administrator\Dominio\Acesso\MudancaDeEstadoDoAcesso;
use InvalidArgumentException;

/** RN-91: a Segurança muda o estado de um pedido de acesso; "não atendido" exige o motivo. */
final class MudarEstadoDoAcesso
{
    public function __construct(
        private readonly RepositorioDeAcessos $repositorio,
        private readonly Relogio $relogio,
        private readonly ?ApagarValoresDoPedido $apagarValores = null,
    ) {
    }

    /** @return ?string a mensagem para quem tentou, quando a mudança não vale */
    public function executar(int $numero, string $estado, string $motivo): ?string
    {
        $destino = EstadoAcesso::tryFrom($estado);
        if ($destino === null || $numero <= 0) {
            return 'Escolha um dos estados.';
        }
        try {
            $mudanca = MudancaDeEstadoDoAcesso::para($destino, $motivo);
        } catch (InvalidArgumentException $erro) {
            return $erro->getMessage();
        }
        $this->repositorio->mudarEstado($numero, $mudanca, $this->relogio->agora());
        $this->apagarValores?->executar(FimDoPedido::ACESSO, $numero, $destino->value);

        return null;
    }
}
