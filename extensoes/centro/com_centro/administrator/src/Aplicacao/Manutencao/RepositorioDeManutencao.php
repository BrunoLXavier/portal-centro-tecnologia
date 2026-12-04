<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Manutencao;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Manutencao\MudancaDeEstado;

/** Onde ficam os pedidos de manutenção (RN-57 a RN-63). */
interface RepositorioDeManutencao
{
    /** Grava o pedido como "recebido" e devolve o número (RN-59). */
    public function gravar(PedidoDeManutencao $pedido, ?int $contaId, DateTimeImmutable $quando): int;

    public function mudarEstado(int $numero, MudancaDeEstado $mudanca, DateTimeImmutable $quando): void;

    /** @return list<Solicitacao> os pedidos da conta, do mais novo ao mais antigo */
    public function daConta(int $contaId): array;
}
