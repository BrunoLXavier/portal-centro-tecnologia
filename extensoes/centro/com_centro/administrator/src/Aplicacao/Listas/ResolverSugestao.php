<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Listas;

use DomainException;
use Firjan\Component\Centro\Administrator\Dominio\Listas\AcaoSugestao;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Sugestao;

/** Tela 21 (RN-04): o texto vira opção nova, é associado a uma opção da mesma lista ou é descartado. */
final class ResolverSugestao
{
    public function __construct(private readonly RepositorioDeOpcoes $repositorio)
    {
    }

    /** @throws DomainException quando a sugestão não está pendente ou a opção não serve */
    public function executar(int $sugestaoId, AcaoSugestao $acao, ?int $opcaoId): void
    {
        $sugestao = $this->pendente($sugestaoId);
        $opcaoId = match ($acao) {
            AcaoSugestao::CriarOpcao => $this->repositorio->salvar(
                new Opcao(null, $sugestao->lista, $sugestao->texto, null, 0, true)
            ),
            AcaoSugestao::Associar => $this->opcaoDaMesmaLista($sugestao, $opcaoId),
            AcaoSugestao::Descartar => null,
        };
        $this->repositorio->resolverSugestao($sugestao, $acao, $opcaoId);
    }

    private function pendente(int $sugestaoId): Sugestao
    {
        foreach ($this->repositorio->sugestoesPendentes() as $sugestao) {
            if ($sugestao->id === $sugestaoId) {
                return $sugestao;
            }
        }
        throw new DomainException('Sugestão não encontrada ou já resolvida.');
    }

    private function opcaoDaMesmaLista(Sugestao $sugestao, ?int $opcaoId): int
    {
        $opcao = $opcaoId === null ? null : $this->repositorio->opcao($opcaoId);
        if ($opcao === null || $opcao->lista !== $sugestao->lista) {
            throw new DomainException('Escolha uma opção da mesma lista para associar.');
        }

        return $opcao->id ?? throw new DomainException('Opção sem ID.');
    }
}
