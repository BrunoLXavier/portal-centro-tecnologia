<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Administrativo;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\MudancaDeEstadoDoAdministrativo;

/**
 * Onde ficam os pedidos administrativos (RN-105 a RN-111). As respostas chegam com os campos sensíveis já cifrados;
 * o repositório recusa gravar campo sensível sem cifra (riscos do plano da fase 5).
 */
interface RepositorioDeAdministrativos
{
    /** @return int o número do pedido */
    public function registrar(PedidoGuardado $pedido, ?int $contaId, DateTimeImmutable $quando): int;

    /** RN-110: o texto vale para "aguardando correção" e "não atendido"; nos outros estados, ele se apaga. */
    public function mudarEstado(int $numero, MudancaDeEstadoDoAdministrativo $mudanca, DateTimeImmutable $quando): void;

    /** @return list<AdministrativoResumido> os pedidos feitos por esta conta, do mais novo ao mais antigo */
    public function daConta(int $contaId): array;

    /** O pedido, só quando é desta conta (RN-110). */
    public function daContaPorNumero(int $numero, int $contaId): ?AdministrativoResumido;

    /**
     * RN-110: guarda o comentário numa rodada nova e põe o pedido de volta em "recebido", em destaque.
     *
     * @return int a rodada da correção
     */
    public function registrarCorrecao(int $numero, string $comentario, DateTimeImmutable $quando): int;
}
