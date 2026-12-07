<?php

declare(strict_types=1);

namespace Testes\Centro\Apoio;

use Firjan\Component\Centro\Administrator\Aplicacao\Contas\ContaDoSite;
use Firjan\Component\Centro\Administrator\Aplicacao\Contas\ContasDoSite;
use Firjan\Component\Centro\Administrator\Dominio\Contas\IdentidadeMicrosoft;

/** Contas do site para os testes da entrada pela Microsoft. */
final class ContasEmMemoria implements ContasDoSite
{
    /** @var array<int, array{email: string, nome: string, bloqueada: bool, oid: ?string, grupo: string}> */
    public array $contas = [];

    public function comConta(int $id, string $email, bool $bloqueada = false, ?string $oid = null): self
    {
        $this->contas[$id] = ['email' => $email, 'nome' => 'Antes', 'bloqueada' => $bloqueada, 'oid' => $oid,
            'grupo' => 'Contribuidor'];

        return $this;
    }

    public function porOid(string $oid): ?ContaDoSite
    {
        foreach ($this->contas as $id => $conta) {
            if ($conta['oid'] === $oid) {
                return new ContaDoSite($id, $conta['bloqueada'], $conta['oid']);
            }
        }

        return null;
    }

    public function porEmail(string $email): ?ContaDoSite
    {
        foreach ($this->contas as $id => $conta) {
            if (mb_strtolower($conta['email']) === mb_strtolower($email)) {
                return new ContaDoSite($id, $conta['bloqueada'], $conta['oid']);
            }
        }

        return null;
    }

    public function ligar(int $conta, string $oid): void
    {
        $this->contas[$conta]['oid'] = $oid;
    }

    public function criar(IdentidadeMicrosoft $identidade): int
    {
        $id = count($this->contas) + 100;
        $this->contas[$id] = ['email' => $identidade->email, 'nome' => $identidade->nome, 'bloqueada' => false,
            'oid' => null, 'grupo' => 'Registrado'];

        return $id;
    }

    public function atualizar(int $conta, IdentidadeMicrosoft $identidade): void
    {
        $this->contas[$conta]['nome'] = $identidade->nome;
        $this->contas[$conta]['email'] = $identidade->email;
    }
}
