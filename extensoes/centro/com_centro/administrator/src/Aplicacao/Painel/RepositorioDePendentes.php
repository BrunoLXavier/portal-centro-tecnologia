<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Painel;

use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;

/** Porta dos registros que esperam a administração, um tipo por tela de Pedidos (RN-162, RN-163). */
interface RepositorioDePendentes
{
    /** O tipo é um de ContarPendentes::TIPOS. */
    public function pendencia(string $tipo): Pendencia;

    /** @return list<Visita> as visitas e os eventos solicitados */
    public function visitasSolicitadas(): array;

    /** Os pedidos de manutenção recebidos com prioridade urgente. */
    public function manutencoesUrgentes(): int;
}
