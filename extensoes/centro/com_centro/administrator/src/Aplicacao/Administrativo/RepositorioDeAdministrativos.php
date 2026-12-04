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
}
