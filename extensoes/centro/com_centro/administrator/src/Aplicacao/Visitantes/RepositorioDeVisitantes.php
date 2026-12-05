<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitantes;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\CpfGuardado;

/** Onde ficam os visitantes dos pedidos e o código de correção (RN-98 a RN-101). O CPF já chega cifrado. */
interface RepositorioDeVisitantes
{
    /**
     * Troca a lista do pedido. Visitante com id e CPF vazio mantém o CPF já gravado.
     *
     * @param array<int, array{Visitante, CpfGuardado}> $visitantes
     */
    public function substituir(int $visitaId, array $visitantes, DateTimeImmutable $quando): void;

    /** @return list<VisitanteGravado> */
    public function daVisita(int $visitaId): array;

    public function gravarCodigo(int $visitaId, string $resumo): void;

    public function codigo(int $visitaId): ?CodigoGuardado;

    public function registrarTentativa(int $visitaId, int $tentativas, ?DateTimeImmutable $bloqueadoAte): void;

    /** O fim do pedido do site feito por esta conta, ou nulo quando não é dela (RN-100). */
    public function fimDoPedidoDaConta(int $visitaId, int $contaId): ?DateTimeImmutable;

    /**
     * Visitantes dos pedidos aprovados que ocupam o dia e os avulsos do dia, em ordem de horário (RN-102, RN-103).
     * A busca acha pelo nome ou pela empresa.
     *
     * @return list<VisitanteDoDia>
     */
    public function doDia(DateTimeImmutable $dia, string $busca): array;

    public function gravarAvulso(VisitanteAvulso $visitante, CpfGuardado $cpf, DateTimeImmutable $quando): void;

    /**
     * RN-101: CPF e telefone dos visitantes cujo pedido (ou dia do avulso) terminou antes do limite, que é relógio
     * de parede do prédio.
     */
    public function apagarDadosVencidos(DateTimeImmutable $limite, DateTimeImmutable $quando): int;
}
