<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ApoioDoPredio;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ConferenciasDoPedido;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\OpcoesDoPedido;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\GradeDeHorarios;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class ConferenciasDoPedidoTest extends TestCase
{
    private const ALIMENTACAO_COM_CONTABEIS = 6;

    private ConferenciasDoPedido $conferencias;

    protected function setUp(): void
    {
        $this->conferencias = new ConferenciasDoPedido(new OpcoesDoPedido(
            new GradeDeHorarios('08:00', '18:00', [1, 2, 3, 4, 5]),
            [self::ALIMENTACAO_COM_CONTABEIS]
        ));
    }

    #[TestDox('RN-13: o pedido pode atravessar dias; só as duas pontas seguem o funcionamento')]
    public function testAtravessaDias(): void
    {
        self::assertSame([], $this->periodo('2026-12-10 17:00', '2026-12-14 09:00'));
        self::assertArrayHasKey('fim_em', $this->periodo('2026-12-10 17:00', '2026-12-12 09:00'));
    }

    #[TestDox('RN-13: início antes de hoje, fim antes do início e data ilegível são recusados')]
    public function testPeriodoInvalido(): void
    {
        self::assertSame(['inicio_em'], array_keys($this->periodo('2026-12-04 09:00', '2026-12-04 10:00')));
        self::assertSame(['fim_em'], array_keys($this->periodo('2026-12-10 10:00', '2026-12-10 09:00')));
        self::assertSame(['inicio_em'], array_keys($this->periodo('amanhã', '2026-12-10 09:00')));
        self::assertSame([], $this->periodo('2026-12-07 10:00', '2026-12-07 11:00'), 'hoje vale');
    }

    #[TestDox('RN-28, RN-137: pessoas sempre; placas só com estacionamento; contábeis só com a alimentação que pede')]
    public function testApoio(): void
    {
        self::assertSame(['pessoas'], array_keys($this->apoio(['pessoas' => '0'])));
        self::assertSame(['pessoas'], array_keys($this->apoio(['pessoas' => 'dez'])));
        self::assertSame(['placas'], array_keys($this->apoio(['estacionamento' => '1'])));
        self::assertSame([], $this->apoio(['estacionamento' => '0']));
        self::assertSame(
            ['centro_custo', 'item_contabil', 'classe_valor'],
            array_keys($this->apoio(['alimentacao_id' => '6']))
        );
        self::assertSame([], $this->apoio(['alimentacao_id' => '5']));
    }

    #[TestDox('RN-148: com as listas cadastradas, o dado contábil é uma opção aceita ou o texto do "Outro"')]
    public function testContabeisPelaLista(): void
    {
        self::assertSame(
            [],
            $this->contabeisDaLista(['centro_custo' => '20', 'item_contabil' => '30', 'classe_valor' => '40'])
        );
        self::assertSame(
            ['centro_custo', 'item_contabil_outro', 'classe_valor_outro'],
            array_keys($this->contabeisDaLista([
                'centro_custo' => '99', 'item_contabil' => 'outro', 'classe_valor' => 'outro',
                'classe_valor_outro' => str_repeat('x', 101),
            ]))
        );
        self::assertSame([], $this->contabeisDaLista([
            'centro_custo' => '20', 'item_contabil' => 'outro', 'item_contabil_outro' => '123',
            'classe_valor' => '40',
        ]));
    }

    #[TestDox('RN-148, RN-04: o "Outro" grava o texto, sem opção, e vira sugestão da lista')]
    public function testOutroViraSugestao(): void
    {
        $apoio = new ApoioDoPredio([
            'pessoas' => '10', 'centro_custo' => '20', 'item_contabil' => 'outro', 'item_contabil_outro' => '123',
            'classe_valor' => 'Texto livre',
        ]);
        $colunas = $apoio->paraColunas(['centro_custo' => true, 'item_contabil' => true, 'classe_valor' => false]);

        self::assertSame([20, null], [$colunas['centro_custo_id'], $colunas['centro_custo_texto']]);
        self::assertSame([null, '123'], [$colunas['item_contabil_id'], $colunas['item_contabil']]);
        self::assertSame([null, 'Texto livre'], [$colunas['classe_valor_id'], $colunas['classe_valor']]);
        self::assertSame([Lista::ItensContabeis->value => '123'], $colunas['sugestoes_contabeis']);
        self::assertSame([], $apoio->paraColunas(null)['sugestoes_contabeis'], 'sem a alimentação, nada se grava');
    }

    #[TestDox('RN-26, RN-27: "Qual projeto?" só com Sim; a iniciativa é interna ou cliente')]
    public function testProjetoEIniciativa(): void
    {
        $erros = [];
        $this->conferencias->projetoEIniciativa(true, '', 'outra', $erros);
        self::assertSame(['projeto', 'iniciativa'], array_keys($erros));
        $erros = [];
        $this->conferencias->projetoEIniciativa(false, '', 'interna', $erros);
        $this->conferencias->projetoEIniciativa(true, 'Projeto X', 'cliente', $erros);
        self::assertSame([], $erros);
    }

    #[TestDox('RN-48: sem a ciência dos prazos o pedido não vai')]
    public function testCiencia(): void
    {
        $erros = [];
        $this->conferencias->ciencia(true, $erros);
        self::assertSame([], $erros);
        $this->conferencias->ciencia(false, $erros);
        self::assertSame(['ciente'], array_keys($erros));
    }

    /**
     * @param array<string, string> $campos
     * @return array<string, string>
     */
    private function contabeisDaLista(array $campos): array
    {
        $conferencias = new ConferenciasDoPedido(new OpcoesDoPedido(
            new GradeDeHorarios('08:00', '18:00', [1, 2, 3, 4, 5]),
            [self::ALIMENTACAO_COM_CONTABEIS],
            centrosDeCusto: [20],
            itensContabeis: [30],
            classesValor: [40],
        ));
        $erros = [];
        $conferencias->apoio(new ApoioDoPredio($campos + ['pessoas' => '10', 'alimentacao_id' => '6']), null, $erros);

        return $erros;
    }

    /** @return array<string, string> */
    private function periodo(string $inicio, string $fim): array
    {
        $erros = [];
        $this->conferencias->periodo($inicio, $fim, new DateTimeImmutable('2026-12-07 10:00'), $erros);

        return $erros;
    }

    /**
     * @param array<string, string> $campos
     * @return array<string, string>
     */
    private function apoio(array $campos): array
    {
        $erros = [];
        $this->conferencias->apoio(new ApoioDoPredio($campos + ['pessoas' => '10']), null, $erros);

        return $erros;
    }
}
