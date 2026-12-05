<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Formularios;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\PedidoAdministrativo;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\PedirEvento;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\PedirVisita;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\Solicitante;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Ajuste;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Catalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\ConferenciaDosAjustes;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\ConfiguracaoEfetiva;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Limites;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TetoDoServidor;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class ConfiguracaoEfetivaTest extends TestCase
{
    private const MB = 1024 * 1024;

    #[TestDox('RN-114: sem ajuste, a configuração efetiva é o catálogo, na ordem dele, sem campo mudado')]
    public function testSemAjuste(): void
    {
        $catalogo = PedirVisita::catalogo();
        $efetiva = self::efetiva($catalogo, []);
        $chaves = array_map(static fn ($campo): string => $campo->chave(), $efetiva->todosOsCampos());
        $doCatalogo = [];
        foreach ($catalogo->blocos as $bloco) {
            foreach ($bloco->campos as $campo) {
                $doCatalogo[] = $campo->chave;
            }
        }
        self::assertSame($doCatalogo, array_values(array_intersect($chaves, $doCatalogo)));
        self::assertSame([], $efetiva->ajustados());
        self::assertFalse($efetiva->campo('laboratorios')?->mudado);
    }

    #[TestDox('RN-114: renomear e subir "Laboratórios" duas posições muda nome e lugar; o resto segue')]
    public function testRenomearEOrdenar(): void
    {
        $catalogo = PedirVisita::catalogo();
        $antes = self::chavesDoBloco($catalogo, 'a_visita');
        // A ordem é a posição no catálogo: 3 põe "Laboratórios" logo depois da procedência, acima da área de
        // interesse e do objetivo (que leva consigo o texto do "não está na lista").
        $efetiva = self::efetiva($catalogo, [
            self::ajuste('a_visita', 'laboratorios', rotulo: 'Laboratórios do roteiro', ordem: 3),
        ]);
        $depois = self::chavesEfetivasDoBloco($efetiva, 'a_visita');
        $esperado = array_values(array_diff($antes, ['laboratorios']));
        array_splice($esperado, array_search('procedencia', $esperado, true) + 1, 0, ['laboratorios']);
        self::assertSame($esperado, $depois);
        self::assertSame('Laboratórios do roteiro', $efetiva->campo('laboratorios')?->rotuloDigitado);
        self::assertTrue($efetiva->campo('laboratorios')->mudado);
    }

    #[TestDox('RN-114: desligar "Dados contábeis" na visita não mexe no evento')]
    public function testCadaFormularioTemASua(): void
    {
        $desligado = [self::ajuste('apoio', 'dados_contabeis', aparece: false)];
        self::assertFalse(self::efetiva(PedirVisita::catalogo(), $desligado)->campo('dados_contabeis')?->aparece);
        self::assertTrue(self::efetiva(PedirEvento::catalogo(), [])->campo('dados_contabeis')?->aparece);
    }

    #[TestDox('RN-115: travado não se desliga nem perde o obrigatório, também por requisição forjada')]
    public function testTravados(): void
    {
        $catalogo = PedirVisita::catalogo();
        $ajustes = [
            self::ajuste('quando', 'inicio_em', aparece: false),
            self::ajuste('a_visita', 'tipo_id', obrigatorio: false),
        ];
        $erros = ConferenciaDosAjustes::erros($catalogo, $ajustes, self::teto());
        self::assertArrayHasKey('quando.inicio_em', $erros);
        self::assertArrayHasKey('a_visita.tipo_id', $erros);
        $efetiva = self::efetiva($catalogo, $ajustes);
        self::assertTrue($efetiva->campo('inicio_em')?->aparece);
        self::assertTrue($efetiva->campo('tipo_id')?->obrigatorio);
    }

    #[TestDox('RN-116: Solicitante fica no início, ciência no fim e campo não muda de bloco')]
    public function testPosicoes(): void
    {
        $catalogo = PedirVisita::catalogo();
        $erros = ConferenciaDosAjustes::erros($catalogo, [
            self::ajuste('solicitante', null, ordem: 3),
            self::ajuste('ciencia', null, ordem: 0),
            self::ajuste('apoio', 'laboratorios', rotulo: 'Fora do lugar'),
        ], self::teto());
        self::assertSame(['solicitante', 'ciencia', 'apoio.laboratorios'], array_keys($erros));
    }

    #[TestDox('RN-117: desligar "É de um projeto?" desliga "Qual projeto?"; com "Não", ele não é exigido')]
    public function testDependentes(): void
    {
        $catalogo = PedirVisita::catalogo();
        $bloco = self::blocoDe($catalogo, 'de_projeto');
        $efetiva = self::efetiva($catalogo, [self::ajuste($bloco, 'de_projeto', aparece: false)]);
        self::assertFalse($efetiva->campo('projeto')?->aparece);
        $ligado = self::efetiva($catalogo, []);
        self::assertArrayNotHasKey('projeto', $ligado->conferir(['de_projeto' => '0', 'projeto' => '']));
        self::assertArrayHasKey('projeto', $ligado->conferir(['de_projeto' => '1', 'projeto' => '']));
    }

    #[TestDox('RN-118: 7 arquivos de 10 MB passam dos 60 MB por envio e são recusados ao salvar')]
    public function testTetoAoSalvar(): void
    {
        $catalogo = PedirEvento::catalogo();
        $bloco = self::blocoDe($catalogo, 'documentos');
        $erros = ConferenciaDosAjustes::erros($catalogo, [
            self::ajuste($bloco, 'documentos', limites: new Limites(arquivos: 7, megabytes: 10)),
        ], self::teto());
        self::assertArrayHasKey($bloco . '.documentos', $erros);
    }

    #[TestDox('RN-118 (foco 4): teto do servidor que caiu depois do ajuste vale sem erro; ajuste órfão é ignorado')]
    public function testTetoQueCaiuEOrfao(): void
    {
        $catalogo = PedirEvento::catalogo();
        $bloco = self::blocoDe($catalogo, 'documentos');
        $efetiva = ConfiguracaoEfetiva::de($catalogo, [], [
            self::ajuste($bloco, 'documentos', limites: new Limites(arquivos: 5, megabytes: 10)),
            self::ajuste($bloco, 'campo_que_saiu', rotulo: 'Órfão'),
        ], new TetoDoServidor(4 * self::MB, 20 * self::MB));
        $limites = $efetiva->campo('documentos')?->limites;
        self::assertSame(4, $limites?->megabytes);
        self::assertLessThanOrEqual(20, $limites->arquivos * $limites->megabytes);
        self::assertNull($efetiva->campo('campo_que_saiu'));
    }

    #[TestDox('RN-119: campo desligado guarda a data em que foi desligado')]
    public function testDesligadoEm(): void
    {
        $efetiva = self::efetiva(PedirVisita::catalogo(), [self::ajuste('apoio', 'dados_contabeis', aparece: false)]);
        self::assertSame('2026-12-05', $efetiva->campo('dados_contabeis')?->desligadoEm?->format('Y-m-d'));
        self::assertNull($efetiva->campo('pessoas')?->desligadoEm);
    }

    #[TestDox('RN-120 (foco 3): o valor de campo desligado é descartado e o obrigatório novo é exigido')]
    public function testServidor(): void
    {
        $efetiva = self::efetiva(PedirVisita::catalogo(), [
            self::ajuste('apoio', 'dados_contabeis', aparece: false),
            self::ajuste('apoio', 'alimentacao_id', obrigatorio: true),
        ]);
        self::assertArrayNotHasKey('dados_contabeis', $efetiva->descartarDesligados(['dados_contabeis' => 'forjado']));
        self::assertArrayHasKey('alimentacao_id', $efetiva->conferir(['alimentacao_id' => '']));
    }

    #[TestDox('RN-116: no pedido administrativo, a mesma chave em tipos diferentes tem configuração própria')]
    public function testChaveRepetidaPorBloco(): void
    {
        $efetiva = self::efetiva(PedidoAdministrativo::catalogo(), [
            self::ajuste('compra_direta', 'codigo_produto', aparece: false),
        ]);
        self::assertFalse($efetiva->campoDoBloco('compra_direta', 'codigo_produto')?->aparece);
        self::assertTrue($efetiva->campoDoBloco('armazem', 'codigo_produto')?->aparece);
    }

    #[TestDox('RN-116: o bloco Solicitante se configura uma vez e vale nos formulários que o usam')]
    public function testComum(): void
    {
        $solicitante = ConfiguracaoEfetiva::de(Solicitante::catalogo(), [], [
            self::ajuste(Solicitante::CHAVE, 'telefone', rotulo: 'Celular'),
        ], self::teto());
        $comuns = [Solicitante::CHAVE => $solicitante];
        $visita = ConfiguracaoEfetiva::de(PedirVisita::catalogo(), $comuns, [], self::teto());
        self::assertSame('Celular', $visita->comum(Solicitante::CHAVE)?->campo('telefone')?->rotuloDigitado);
    }

    /** @param list<Ajuste> $ajustes */
    private static function efetiva(Catalogo $catalogo, array $ajustes): ConfiguracaoEfetiva
    {
        return ConfiguracaoEfetiva::de($catalogo, [], $ajustes, self::teto());
    }

    private static function teto(): TetoDoServidor
    {
        return new TetoDoServidor(10 * self::MB, 60 * self::MB);
    }

    private static function ajuste(
        string $bloco,
        ?string $campo,
        ?string $rotulo = null,
        ?bool $aparece = null,
        ?bool $obrigatorio = null,
        ?Limites $limites = null,
        ?int $ordem = null,
    ): Ajuste {
        return new Ajuste(
            $bloco,
            $campo,
            $rotulo,
            null,
            $aparece,
            $obrigatorio,
            $limites,
            $ordem,
            new DateTimeImmutable('2026-12-05 13:30:00'),
            1
        );
    }

    /** @return list<string> */
    private static function chavesDoBloco(Catalogo $catalogo, string $bloco): array
    {
        return array_map(static fn ($campo): string => $campo->chave, $catalogo->bloco($bloco)->campos ?? []);
    }

    /** @return list<string> */
    private static function chavesEfetivasDoBloco(ConfiguracaoEfetiva $efetiva, string $chave): array
    {
        foreach ($efetiva->blocos() as [$bloco, $campos]) {
            if ($bloco->chave === $chave) {
                return array_map(static fn ($campo): string => $campo->chave(), $campos);
            }
        }

        return [];
    }

    private static function blocoDe(Catalogo $catalogo, string $campo): string
    {
        foreach ($catalogo->blocos as $bloco) {
            if ($bloco->campo($campo) !== null) {
                return $bloco->chave;
            }
        }
        self::fail("Campo fora do catálogo: {$campo}");
    }
}
