<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitantes;

use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\AvisoPorEmail;
use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\EnderecosDosAvisos;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;

/**
 * RN-104: na hora das opções, manda ao e-mail da recepção quantos visitantes o dia tem e em quantos pedidos, sem
 * nomes. Dia sem visitantes, ou sem e-mail da recepção, não manda nada. A rotina roda de hora em hora; só a da hora
 * marcada manda.
 */
final class MandarResumoDaRecepcao
{
    public function __construct(
        private readonly RepositorioDeVisitantes $visitantes,
        private readonly AvisoPorEmail $email,
        private readonly EnderecosDosAvisos $enderecos,
        private readonly Relogio $relogio,
    ) {
    }

    /** @return int quantos visitantes o resumo contou; 0 quando não mandou */
    public function executar(int $hora): int
    {
        $para = $this->enderecos->recepcao();
        $agora = $this->relogio->agora();
        if ($para === null || (int) $agora->format('G') !== $hora) {
            return 0;
        }
        // O dia do prédio, sem fuso, como as datas das visitas (seção 15 do AGENTS.md).
        $dia = new \DateTimeImmutable($agora->format('Y-m-d'));
        $doDia = $this->visitantes->doDia($dia, '');
        if ($doDia === []) {
            return 0;
        }
        $pedidos = array_unique(array_filter(array_map(
            static fn (VisitanteDoDia $visitante): ?int => $visitante->pedido,
            $doDia
        )));
        $this->email->resumoDaRecepcao($dia, count($doDia), count($pedidos), $para);

        return count($doDia);
    }
}
