<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Acesso;

use Firjan\Component\Centro\Administrator\Dominio\Acesso\EstadoAcesso;

/** Um pedido de acesso em Minhas solicitações (RN-63): sem CPF nem crachá. */
final readonly class AcessoResumido
{
    /** @param list<string> $pedidos os nomes das opções de Hub+, áreas comuns e área restrita */
    public function __construct(
        public int $numero,
        public string $quemRecebe,
        public array $pedidos,
        public EstadoAcesso $estado,
        public ?string $motivo,
        public string $criadoEm,
    ) {
    }
}
