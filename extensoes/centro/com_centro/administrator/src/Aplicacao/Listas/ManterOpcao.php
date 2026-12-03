<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Listas;

use DomainException;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;

/** Cria, altera e exclui opções das listas (RF-01), com a regra de exclusão de RN-02. */
final class ManterOpcao
{
    public function __construct(private readonly RepositorioDeOpcoes $repositorio)
    {
    }

    public function salvar(Opcao $opcao): int
    {
        return $this->repositorio->salvar($opcao);
    }

    /** @throws DomainException quando a opção não existe ou já foi usada */
    public function excluir(int $opcaoId): void
    {
        $opcao = $this->repositorio->opcao($opcaoId)
            ?? throw new DomainException('Opção não encontrada.');
        if (!$opcao->podeSerExcluida($this->repositorio->usos($opcaoId))) {
            throw new DomainException("A opção \"{$opcao->nome}\" já foi usada: desative em vez de excluir.");
        }
        $this->repositorio->excluir($opcaoId);
    }
}
