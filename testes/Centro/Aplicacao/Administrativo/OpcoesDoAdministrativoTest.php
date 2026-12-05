<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Administrativo;

use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\OpcoesDoAdministrativo;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Predio\CentrosDeCusto;
use Firjan\Component\Centro\Administrator\Dominio\Predio\LigacaoDeCentroDeCusto;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class OpcoesDoAdministrativoTest extends TestCase
{
    private OpcoesDoAdministrativo $opcoes;

    protected function setUp(): void
    {
        $this->opcoes = new OpcoesDoAdministrativo(
            [Lista::CentrosCusto->value => [11, 12, 13], Lista::Rubricas->value => [7]],
            [1 => [5 => 'QV Exemplo', 6 => 'CBT Exemplo'], 2 => [8 => 'CIF Exemplo']],
            new CentrosDeCusto([
                new LigacaoDeCentroDeCusto(11, 1),
                new LigacaoDeCentroDeCusto(12, null, 5),
                new LigacaoDeCentroDeCusto(99, null, 8),
            ])
        );
    }

    #[TestDox('RN-134: a unidade mostra só as suas coordenações; com "Outra", todas as que têm unidade')]
    public function testCoordenacoesDaUnidade(): void
    {
        self::assertSame([5 => 'QV Exemplo', 6 => 'CBT Exemplo'], $this->opcoes->coordenacoesDa(1));
        self::assertSame([], $this->opcoes->coordenacoesDa(3));
        self::assertSame([5, 6, 8], array_keys($this->opcoes->coordenacoesDa(null)));
    }

    #[TestDox('RN-137: o centro de custo vem da coordenação; sem nenhum nela, da unidade')]
    public function testCentrosDaCoordenacaoEDaUnidade(): void
    {
        self::assertSame([12], $this->opcoes->idsPara(1, 5)[Lista::CentrosCusto->value]);
        self::assertSame([11], $this->opcoes->idsPara(1, 6)[Lista::CentrosCusto->value]);
        self::assertSame([7], $this->opcoes->idsPara(1, 5)[Lista::Rubricas->value]);
    }

    #[TestDox('RN-137: sem centro ativo ligado à coordenação nem à unidade, vale a lista inteira')]
    public function testListaInteira(): void
    {
        self::assertSame([11, 12, 13], $this->opcoes->idsPara(2, 8)[Lista::CentrosCusto->value]);
        self::assertSame([11, 12, 13], $this->opcoes->idsPara(null, null)[Lista::CentrosCusto->value]);
    }
}
