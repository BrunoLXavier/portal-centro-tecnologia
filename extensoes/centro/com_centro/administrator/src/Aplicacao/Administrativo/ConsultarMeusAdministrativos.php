<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Administrativo;

/** RN-63, RN-96: os pedidos administrativos da conta que entrou, do mais novo ao mais antigo. */
final class ConsultarMeusAdministrativos
{
    public function __construct(private readonly RepositorioDeAdministrativos $repositorio)
    {
    }

    /** @return list<AdministrativoResumido> */
    public function executar(int $contaId): array
    {
        return $this->repositorio->daConta($contaId);
    }
}
