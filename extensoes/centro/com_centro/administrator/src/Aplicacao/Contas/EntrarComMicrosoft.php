<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Contas;

use Firjan\Component\Centro\Administrator\Dominio\Contas\ContaDaFirjan;
use Firjan\Component\Centro\Administrator\Dominio\Contas\IdentidadeMicrosoft;

/**
 * RN-174, RN-175 e RN-177: decide qual conta do site recebe quem a Microsoft mandou. Acha pela ligação (`oid`) e,
 * sem ela, pelo e-mail, ligando a conta que já existia; sem nenhuma, cria uma no grupo Registrado. Nome e e-mail
 * são regravados a cada entrada. Conta bloqueada, ou com e-mail já ligado a outra pessoa, não entra.
 */
final class EntrarComMicrosoft
{
    public function __construct(private readonly ContasDoSite $contas, private readonly string $diretorioDaFirjan)
    {
    }

    public function executar(IdentidadeMicrosoft $identidade): ResultadoDaEntrada
    {
        if (!ContaDaFirjan::eDaFirjan($identidade, $this->diretorioDaFirjan)) {
            return ResultadoDaEntrada::foraDaFirjan();
        }
        $conta = $this->contas->porOid($identidade->oid) ?? $this->contas->porEmail($identidade->email);
        if ($conta === null) {
            $nova = $this->contas->criar($identidade);
            $this->contas->ligar($nova, $identidade->oid);

            return ResultadoDaEntrada::entrou($nova);
        }
        if ($conta->bloqueada || ($conta->oid !== null && $conta->oid !== $identidade->oid)) {
            return ResultadoDaEntrada::recusada();
        }
        if ($conta->oid === null) {
            $this->contas->ligar($conta->id, $identidade->oid);
        }
        $this->contas->atualizar($conta->id, $identidade);

        return ResultadoDaEntrada::entrou($conta->id);
    }
}
