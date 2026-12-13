<?php

declare(strict_types=1);

namespace Testes\Centro\Site;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Site\Helper\CamposDoCaminho;
use Firjan\Component\Centro\Site\Helper\Escolha;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Campos do Pedido administrativo no site: as escolhas obrigatórias são cobradas pelo navegador antes do resumo
 * (RN-133, PEN-009) e os dados contábeis, inclusive o Centro de custo filtrado por script, têm a busca
 * (RN-148, PEN-011).
 */
final class CamposDoCaminhoTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        \defined('_JEXEC') || \define('_JEXEC', 1);
        $apoio = __DIR__ . '/../Apoio/JoomlaMinimo/';
        require_once $apoio . 'Text.php';
        require_once $apoio . 'Factory.php';
        $site = __DIR__ . '/../../../extensoes/centro/com_centro/site/src/Helper/';
        require_once $site . 'Escolha.php';
        require_once $site . 'OpcaoOutro.php';
        require_once $site . 'CamposDoCaminho.php';
    }

    #[TestDox('RN-133: cada opção de uma escolha obrigatória leva required, para o resumo não abrir sem ela')]
    public function testEscolhaObrigatoriaLevaRequired(): void
    {
        $html = (new CamposDoCaminho([], [], []))->para('correios')
            ->escolha('forma_envio', 'COM_CENTRO_ADM_FORMA_ENVIO', ['sedex' => 'A', 'pac' => 'B', 'carta' => 'C']);

        self::assertSame(3, substr_count($html, 'type="radio"'));
        self::assertSame(3, substr_count($html, ' required'));
    }

    #[TestDox('RN-133: a escolha opcional não leva required')]
    public function testEscolhaOpcionalSemRequired(): void
    {
        $html = (new CamposDoCaminho([], [], []))->para('viagens')
            ->escolha('adiantamento', 'COM_CENTRO_ADM_ADIANTAMENTO', ['1' => 'A', '0' => 'B'], false);

        self::assertSame(2, substr_count($html, 'type="radio"'));
        self::assertStringNotContainsString('required', $html);
    }

    #[TestDox('RN-148: o Centro de custo, com as unidades nos atributos das opções, fica dentro da busca')]
    public function testCentroDeCustoComBusca(): void
    {
        $listas = [Lista::CentrosCusto->value => [
            [
                'valor' => '1',
                'texto' => '9100100',
                'definicao' => 'Despesas gerais',
                'atributos' => 'data-unidades="1"',
            ],
        ]];
        $html = (new CamposDoCaminho([], [], $listas))->para('compras')
            ->opcao('centro_custo', 'COM_CENTRO_ADM_CENTRO_CUSTO', Lista::CentrosCusto);

        $busca = '#<joomla-field-fancy-select[^>]*><select[^>]*>.*data-unidades="1"#s';
        self::assertMatchesRegularExpression($busca, $html);
        self::assertStringContainsString('data-label-description="Despesas gerais"', $html);
    }

    #[TestDox('RN-148: a busca envolve a seleção mesmo quando as opções levam atributos')]
    public function testBuscaEnvolveSelecaoComAtributos(): void
    {
        $selecao = '<select><option value="1" data-unidades="2">A</option></select>';

        self::assertSame(
            '<joomla-field-fancy-select search-placeholder="COM_CENTRO_ESCOLHA_BUSCA">' . $selecao
                . '</joomla-field-fancy-select>',
            Escolha::comBusca($selecao),
        );
    }
}
