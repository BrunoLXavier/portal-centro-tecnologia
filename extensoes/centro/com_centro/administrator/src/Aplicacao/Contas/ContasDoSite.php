<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Contas;

use Firjan\Component\Centro\Administrator\Dominio\Contas\IdentidadeMicrosoft;

/** Porta: as contas do site e a ligação de cada uma à pessoa no Entra (RN-175, RN-177). */
interface ContasDoSite
{
    public function porOid(string $oid): ?ContaDoSite;

    /** Sem diferenciar maiúsculas. */
    public function porEmail(string $email): ?ContaDoSite;

    public function ligar(int $conta, string $oid): void;

    /** Cria a conta só no grupo Registrado, com usuário igual ao e-mail e senha que ninguém conhece; devolve o id. */
    public function criar(IdentidadeMicrosoft $identidade): int;

    /** Regrava nome e e-mail com os da Microsoft. */
    public function atualizar(int $conta, IdentidadeMicrosoft $identidade): void;
}
