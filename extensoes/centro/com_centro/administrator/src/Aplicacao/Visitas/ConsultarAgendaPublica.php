<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\AgoraASeguir;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\DetectorDeConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EscopoDoConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\JanelaDaAgenda;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\PedacoDoDia;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Periodo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;

/**
 * Página inicial, sem login: só aprovadas e realizadas, e conflito só entre aprovadas (RN-17), na forma
 * pública (RN-18). Aprovada que já terminou aparece como realizada, sem esperar a tarefa agendada (RN-12).
 */
final class ConsultarAgendaPublica
{
    public function __construct(
        private readonly RepositorioDeVisitas $repositorio,
        private readonly Relogio $relogio,
        private readonly int $diaSemanaSeguinte,
        private readonly string $horaSemanaSeguinte,
    ) {
    }

    public function executar(): AgendaPublica
    {
        $agora = $this->relogio->agora();
        // As visitas guardam o relógio de parede do prédio (DATE e TIME), sem fuso; a comparação também.
        $agoraLocal = new DateTimeImmutable($agora->format('Y-m-d H:i:s'));
        $periodo = (new JanelaDaAgenda())->periodo($agora, $this->diaSemanaSeguinte, $this->horaSemanaSeguinte);
        $visitas = $this->repositorio->publicasEntre($periodo->primeiroDia, $periodo->ultimoDia);
        $cartao = AgoraASeguir::calcular($visitas, $agoraLocal);
        // Fora da janela só pode estar a próxima, quando a janela não tem mais nenhuma (RN-19).
        $aSeguir = $cartao->aSeguir ?? $this->repositorio->proximaAprovadaDepois($agora);
        $publicas = $this->repositorio->publicas(self::ids([...$visitas, $cartao->agora, $aSeguir]));
        $emCurso = array_values(array_filter(
            $visitas,
            static fn (Visita $visita): bool => !self::terminou($visita, $agoraLocal)
        ));
        $item = fn (Visita $visita): ItemDaAgenda => $this->item($visita, $publicas, $emCurso, $agoraLocal);

        return new AgendaPublica(
            $agora,
            $cartao->agora === null ? null : $item($cartao->agora),
            $aSeguir === null ? null : $item($aSeguir),
            $periodo,
            self::porDia(array_map($item, $visitas), $periodo),
            $this->diaDoProximo($aSeguir, $emCurso, $agoraLocal),
        );
    }

    /**
     * RN-196: sem mais nada hoje, todas as visitas do dia da próxima, na ordem do dia; vazio quando a próxima é
     * hoje ou não há próxima.
     *
     * @param list<Visita> $emCurso
     * @return list<ItemDaAgenda>
     */
    private function diaDoProximo(?Visita $aSeguir, array $emCurso, DateTimeImmutable $agora): array
    {
        $dia = $aSeguir?->proximoInicioDepois($agora)?->setTime(0, 0);
        if ($dia === null || $dia->format('Y-m-d') === $agora->format('Y-m-d')) {
            return [];
        }
        $visitas = $this->repositorio->publicasEntre($dia, $dia);
        $publicas = $this->repositorio->publicas(self::ids($visitas));
        $item = fn (Visita $visita): ItemDaAgenda => $this->item($visita, $publicas, $emCurso, $agora);
        $itens = array_map($item, $visitas);

        return self::porDia($itens, new Periodo($dia, $dia));
    }

    /**
     * RN-20: um item por dia que o pedido toca dentro da janela, em ordem de dia e de início.
     *
     * @param list<ItemDaAgenda> $itens
     * @return list<ItemDaAgenda>
     */
    private static function porDia(array $itens, Periodo $periodo): array
    {
        $porDia = [];
        foreach ($itens as $item) {
            foreach (PedacoDoDia::dosDias($item->visita->dias(), $periodo) as $pedaco) {
                $porDia[] = $item->comPedaco($pedaco);
            }
        }
        usort(
            $porDia,
            static fn (ItemDaAgenda $a, ItemDaAgenda $b): int => $a->pedaco?->inicio <=> $b->pedaco?->inicio
        );

        return $porDia;
    }

    /**
     * @param array<int, VisitaPublica> $publicas
     * @param list<Visita> $emCurso as aprovadas da janela que ainda não terminaram
     */
    private function item(Visita $visita, array $publicas, array $emCurso, DateTimeImmutable $agora): ItemDaAgenda
    {
        $publica = $publicas[(int) $visita->id];
        if (self::terminou($visita, $agora)) {
            return new ItemDaAgenda($publica, true, null);
        }
        $conflitos = (new DetectorDeConflito())->conflitos($visita, $emCurso, EscopoDoConflito::SoAprovadas);

        $conflitoAs = $conflitos === [] ? null : $conflitos[0]->intervalo->inicio->format('H:i');

        return new ItemDaAgenda($publica, false, $conflitoAs);
    }

    /**
     * @param list<?Visita> $visitas
     * @return list<int>
     */
    private static function ids(array $visitas): array
    {
        $ids = array_map(static fn (Visita $visita): int => (int) $visita->id, array_filter($visitas));

        return array_values(array_unique($ids));
    }

    /** Realizada, ou aprovada cujo fim já chegou: esmaecida e sem aviso de conflito. */
    private static function terminou(Visita $visita, DateTimeImmutable $agora): bool
    {
        return $visita->estado() === EstadoVisita::Realizada || $visita->intervalo->fim <= $agora;
    }
}
