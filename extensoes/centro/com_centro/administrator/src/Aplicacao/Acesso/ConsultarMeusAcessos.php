<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Acesso;

/** RN-63: os pedidos de acesso da conta que entrou, para Minhas solicitações. */
final class ConsultarMeusAcessos
{
    public function __construct(private readonly RepositorioDeAcessos $repositorio)
    {
    }

    /** @return list<AcessoResumido> */
    public function executar(int $contaId): array
    {
        return $contaId > 0 ? $this->repositorio->daConta($contaId) : [];
    }
}
