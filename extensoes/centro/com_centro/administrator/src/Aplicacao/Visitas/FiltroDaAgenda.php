<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Periodo;

/**
 * A agenda completa (RN-94): a visão (semana ou mês), o dia de referência e os filtros por texto, sala e unidade,
 * que valem nas duas visões. Sala e unidade vêm pelo nome, como aparecem no cartão.
 */
final readonly class FiltroDaAgenda
{
    public const SEMANA = 'semana';
    public const MES = 'mes';

    public string $visao;

    public function __construct(
        string $visao,
        public DateTimeImmutable $dia,
        public string $texto = '',
        public string $sala = '',
        public string $unidade = '',
    ) {
        $this->visao = $visao === self::MES ? self::MES : self::SEMANA;
    }

    /** Semana de segunda a domingo; no mês, as semanas inteiras que cobrem o mês, como na grade. */
    public function periodo(): Periodo
    {
        $inicio = $this->visao === self::MES ? $this->dia->modify('first day of this month') : $this->dia;
        $fim = $this->visao === self::MES ? $this->dia->modify('last day of this month') : $this->dia;

        return new Periodo(
            $inicio->modify('monday this week')->setTime(0, 0),
            $fim->modify('sunday this week')->setTime(0, 0)
        );
    }

    public function aceita(VisitaPublica $visita): bool
    {
        $busca = mb_strtolower($this->texto);
        $texto = mb_strtolower(implode(' ', [$visita->titulo(), ...$visita->organizacoes]));

        return ($busca === '' || str_contains($texto, $busca))
            && ($this->sala === '' || str_starts_with((string) $visita->sala, $this->sala))
            && ($this->unidade === '' || $visita->unidade === $this->unidade);
    }
}
