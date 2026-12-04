<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Administrativo;

use DateTimeImmutable;

/**
 * Onde ficam os pedidos administrativos (RN-105 a RN-111). As respostas chegam com os campos sensíveis já cifrados;
 * o repositório recusa gravar campo sensível sem cifra (riscos do plano da fase 5).
 */
interface RepositorioDeAdministrativos
{
    /** @return int o número do pedido */
    public function registrar(PedidoGuardado $pedido, ?int $contaId, DateTimeImmutable $quando): int;
}
