<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Manutencao;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;
use Firjan\Component\Centro\Administrator\Dominio\Manutencao\EstadoManutencao;
use Firjan\Component\Centro\Administrator\Dominio\Manutencao\MudancaDeEstado;
use InvalidArgumentException;

/** RN-60: a equipe ou a Administração mudam o estado de um pedido; "não atendido" exige o motivo. */
final class MudarEstadoDaManutencao
{
    public function __construct(
        private readonly RepositorioDeManutencao $repositorio,
        private readonly Relogio $relogio,
    ) {
    }

    /** @return ?string a mensagem para quem tentou, quando a mudança não vale */
    public function executar(int $numero, string $estado, string $motivo): ?string
    {
        $destino = EstadoManutencao::tryFrom($estado);
        if ($destino === null || $numero <= 0) {
            return 'Escolha um dos estados.';
        }
        try {
            $mudanca = MudancaDeEstado::para($destino, $motivo);
        } catch (InvalidArgumentException $erro) {
            return $erro->getMessage();
        }
        $this->repositorio->mudarEstado($numero, $mudanca, $this->relogio->agora());

        return null;
    }
}
