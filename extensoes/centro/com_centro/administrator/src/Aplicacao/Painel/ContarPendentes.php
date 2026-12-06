<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Painel;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\RepositorioDeVisitas;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\DetectorDeConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EscopoDoConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;
use InvalidArgumentException;

/**
 * O que espera a administração em cada tipo (RN-163): visitas e eventos solicitados, manutenção, acesso e
 * administrativo recebidos, notícias enviadas recebidas e sugestões pendentes. O nome do tipo é o da tela da lista,
 * para a permissão da tela valer também para o número (RN-162).
 */
final class ContarPendentes
{
    public const TIPOS = ['visitas', 'manutencoes', 'acessos', 'administrativos', 'noticiasenviadas', 'sugestoes'];

    public function __construct(
        private readonly RepositorioDePendentes $repositorio,
        private readonly RepositorioDeVisitas $visitas,
    ) {
    }

    public static function conhece(string $tipo): bool
    {
        return \in_array($tipo, self::TIPOS, true);
    }

    /** Só o número e o mais antigo: o que o menu mostra a cada página. */
    public function pendencia(string $tipo): Pendencia
    {
        if (!self::conhece($tipo)) {
            throw new InvalidArgumentException("Tipo de pendência desconhecido: {$tipo}");
        }

        return $this->repositorio->pendencia($tipo);
    }

    /** Com o destaque da página Início: visitas com conflito de sala (RN-14) e manutenções urgentes. */
    public function resumo(string $tipo): Pendencia
    {
        $pendencia = $this->pendencia($tipo);

        return match ($tipo) {
            'visitas' => $pendencia->comDestaque($this->solicitadasComConflito()),
            'manutencoes' => $pendencia->comDestaque($this->repositorio->manutencoesUrgentes()),
            default => $pendencia,
        };
    }

    private function solicitadasComConflito(): int
    {
        $detector = new DetectorDeConflito();
        $comConflito = array_filter(
            $this->repositorio->visitasSolicitadas(),
            fn (Visita $visita): bool => $detector->conflitos(
                $visita,
                $this->visitas->sobrepostas($visita->intervalo),
                EscopoDoConflito::SolicitadasEAprovadas
            ) !== []
        );

        return \count($comConflito);
    }
}
