<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\OrigemVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;

interface RepositorioDeVisitas
{
    public function visita(int $id): ?Visita;

    /** @return list<Visita> todas as visitas da data, em qualquer estado */
    public function doDia(DateTimeImmutable $data): array;

    /**
     * Grava a visita nova ou os campos da existente e devolve o ID; a origem só vale para visita nova.
     * Na visita nova, cada texto de "Não está na lista" vira uma sugestão pendente (RN-04).
     */
    public function registrar(DadosDaVisita $dados, OrigemVisita $origem): int;

    /**
     * As visitas na forma que telas públicas podem mostrar (RN-18), sem conflito marcado.
     *
     * @param list<int> $ids
     * @return list<VisitaPublica>
     */
    public function publicas(array $ids): array;

    /** Grava o estado e o motivo da visita. */
    public function gravarEstado(Visita $visita): void;
}
