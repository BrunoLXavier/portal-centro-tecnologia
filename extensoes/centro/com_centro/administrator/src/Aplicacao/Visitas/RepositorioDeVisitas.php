<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\OrigemVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;

interface RepositorioDeVisitas
{
    public function visita(int $id): ?Visita;

    /** @return list<Visita> as visitas que se sobrepõem ao intervalo, em qualquer estado (RN-14) */
    public function sobrepostas(Intervalo $intervalo): array;

    /**
     * Grava a visita nova ou os campos da existente e devolve o ID; a origem só vale para visita nova.
     * Na visita nova, cada texto de "Não está na lista" vira uma sugestão pendente (RN-04).
     */
    public function registrar(DadosDaVisita $dados, OrigemVisita $origem): int;

    /**
     * As visitas na forma que telas públicas podem mostrar (RN-18), sem conflito marcado.
     *
     * @param list<int> $ids
     * @return array<int, VisitaPublica> por ID, em ordem de data e início
     */
    public function publicas(array $ids): array;

    /** @return list<Visita> as aprovadas e realizadas entre as datas, inclusive, em ordem de data e início */
    public function publicasEntre(DateTimeImmutable $primeiroDia, DateTimeImmutable $ultimoDia): array;

    /** A primeira aprovada que começa depois do instante local (RN-19). */
    public function proximaAprovadaDepois(DateTimeImmutable $instante): ?Visita;

    /** @return list<Visita> as aprovadas cujo fim, no horário local, já chegou (RN-12) */
    public function aprovadasTerminadasAte(DateTimeImmutable $instante): array;

    /** Grava o estado e o motivo da visita. */
    public function gravarEstado(Visita $visita): void;
}
