<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Predio;

use Firjan\Component\Centro\Administrator\Aplicacao\Predio\ConsultarContatos;
use Firjan\Component\Centro\Administrator\Aplicacao\Predio\ConsultarQuemEstaNoPredio;
use Firjan\Component\Centro\Administrator\Aplicacao\Predio\FiltroDeContatos;
use Firjan\Component\Centro\Administrator\Aplicacao\Predio\UnidadeNaTela;
use Firjan\Component\Centro\Administrator\Dominio\Predio\Coordenador;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Testes\Centro\Apoio\PredioEmMemoria;

final class ConsultarContatosTest extends TestCase
{
    #[TestDox('RN-143: em destaque na frente: a unidade, a coordenação e o gestor, sem mudar a ordem dos demais')]
    public function testDestaqueNaFrente(): void
    {
        self::assertSame([2, 1], $this->unidades($this->contatos([4], new FiltroDeContatos())));

        $tela = $this->contatos([2], new FiltroDeContatos());
        self::assertSame([1, 2], $this->unidades($tela));
        self::assertSame(['CBT Exemplo', 'QV Exemplo'], array_column($tela[0]->coordenacoes, 'nome'));
        self::assertSame([[2, 1], [1]], $this->gestoresDasCoordenacoes($tela[0]));
        self::assertSame([3], $this->ids($tela[0]->coordenadores));
    }

    #[TestDox('RN-142: o bloco da página inicial mostra só os gestores em destaque')]
    public function testSoDestaque(): void
    {
        $tela = $this->contatos([2], FiltroDeContatos::soDestaque());

        self::assertSame([1], $this->unidades($tela));
        self::assertSame([[2]], $this->gestoresDasCoordenacoes($tela[0]));
        self::assertSame([], $tela[0]->coordenadores);
    }

    #[TestDox('RN-143: a busca acha pela coordenação, pelo nome ou e-mail do gestor e pela unidade')]
    public function testBusca(): void
    {
        $porCoordenacao = $this->contatos([], new FiltroDeContatos('cbt'));
        self::assertSame([1], $this->unidades($porCoordenacao));
        self::assertSame([[1, 2]], $this->gestoresDasCoordenacoes($porCoordenacao[0]));
        self::assertSame([], $porCoordenacao[0]->coordenadores);

        $porEmail = $this->contatos([], new FiltroDeContatos('PESSOA4@'));
        self::assertSame([2], $this->unidades($porEmail));
        self::assertSame([4], $this->ids($porEmail[0]->coordenadores));

        $porNome = $this->contatos([], new FiltroDeContatos('Pessoa 3'));
        self::assertSame([1], $this->unidades($porNome));
        self::assertSame([], $porNome[0]->coordenacoes);
        self::assertSame([3], $this->ids($porNome[0]->coordenadores));

        self::assertSame([2], $this->unidades($this->contatos([], new FiltroDeContatos('unidade b'))));
        self::assertSame([], $this->contatos([], new FiltroDeContatos('ninguem')));
    }

    #[TestDox('RN-143: os filtros por unidade e por coordenação deixam só o que foi escolhido')]
    public function testFiltros(): void
    {
        self::assertSame([2], $this->unidades($this->contatos([], new FiltroDeContatos('', 2))));

        $porCoordenacao = $this->contatos([], new FiltroDeContatos('', null, 10));
        self::assertSame([1], $this->unidades($porCoordenacao));
        self::assertSame(['QV Exemplo'], array_column($porCoordenacao[0]->coordenacoes, 'nome'));
        self::assertSame([], $porCoordenacao[0]->coordenadores);
    }

    /**
     * @param list<int> $destaques
     * @return list<UnidadeNaTela>
     */
    private function contatos(array $destaques, FiltroDeContatos $filtro): array
    {
        $predio = new ConsultarQuemEstaNoPredio(new PredioEmMemoria($destaques));

        return (new ConsultarContatos($predio))->executar(true, $filtro);
    }

    /**
     * @param list<UnidadeNaTela> $tela
     * @return list<int>
     */
    private function unidades(array $tela): array
    {
        return array_map(static fn (UnidadeNaTela $unidade): int => $unidade->unidade->id, $tela);
    }

    /** @return list<list<int>> */
    private function gestoresDasCoordenacoes(UnidadeNaTela $unidade): array
    {
        return array_map(
            fn (array $coordenacao): array => $this->ids($coordenacao['gestores']),
            $unidade->coordenacoes
        );
    }

    /**
     * @param list<Coordenador> $gestores
     * @return list<int>
     */
    private function ids(array $gestores): array
    {
        return array_map(static fn (Coordenador $gestor): int => $gestor->id, $gestores);
    }
}
