<?php

declare(strict_types=1);

namespace Testes\Centro\Infra\Painel;

use Firjan\Plugin\Console\Centro\Comando\ConfigurarPermissoes;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Grupos Notícias e Visitas e eventos (RN-203, RN-204, RF-80): o centro:configurar dá a cada grupo só as permissões
 * do que ele trata. A classe anônima troca a gravação nos ativos do Joomla por um registro das permissões dadas.
 */
final class ConfigurarPermissoesTest extends TestCase
{
    private const PLUGIN = __DIR__ . '/../../../../extensoes/centro/plg_console_centro';

    private const GRUPOS = [
        'Administração' => 6, 'Manutenção' => 10, 'Segurança' => 11, 'Recepção' => 12, 'Financeiro' => 13,
        'Notícias' => 16, 'Visitas e eventos' => 17,
    ];

    /** @var array<int, array<string, list<string>>> */
    private array $permissoes = [];

    /** @var list<int> */
    private array $moldura = [];

    public static function setUpBeforeClass(): void
    {
        \defined('_JEXEC') || \define('_JEXEC', 1);
        require_once self::PLUGIN . '/src/Comando/ConfigurarPermissoes.php';
    }

    protected function setUp(): void
    {
        $comando = $this->comando();
        $comando->configurar();
        $this->permissoes = $comando->permissoes;
        $this->moldura = $comando->moldura;
    }

    #[TestDox('RN-203: Notícias entra no painel e trata artigos, Conecta News, notícias enviadas e mídia')]
    public function testNoticias(): void
    {
        self::assertSame([
            'root.1' => ['core.login.admin'],
            'com_centro' => ['core.manage'],
            'com_content' => [
                'core.manage', 'core.create', 'core.edit', 'core.edit.own', 'core.edit.state', 'core.edit.value',
                'core.execute.transition',
            ],
            'com_media' => ['core.manage', 'core.create'],
        ], $this->permissoes[self::GRUPOS['Notícias']]);
        self::assertContains(self::GRUPOS['Notícias'], $this->moldura);
    }

    #[TestDox('RN-204: Visitas e eventos entra no painel e trata só as visitas e os eventos')]
    public function testVisitasEEventos(): void
    {
        self::assertSame([
            'root.1' => ['core.login.admin'],
            'com_centro' => ['core.manage', 'centro.visitas.gerir'],
        ], $this->permissoes[self::GRUPOS['Visitas e eventos']]);
        self::assertContains(self::GRUPOS['Visitas e eventos'], $this->moldura);
    }

    #[TestDox('RF-80: os grupos que já existiam continuam com as mesmas permissões')]
    public function testGruposDeAntesNaoMudam(): void
    {
        self::assertSame(
            ['root.1' => ['core.login.admin'], 'com_centro' => ['core.manage', 'centro.manutencao.gerir']],
            $this->permissoes[self::GRUPOS['Manutenção']]
        );
        self::assertSame(
            ['root.1' => ['core.login.admin'], 'com_centro' => ['core.manage', 'centro.administrativo.gerir']],
            $this->permissoes[self::GRUPOS['Financeiro']]
        );
        self::assertArrayNotHasKey('com_content', $this->permissoes[self::GRUPOS['Administração']]);
        self::assertSame(
            [10, 11, 12, 13, 16, 17],
            $this->moldura,
            'A moldura do painel abre às equipes, e a Administração (filha de Gerente) já a tem.'
        );
    }

    private function comando(): object
    {
        return new class (self::GRUPOS) {
            use ConfigurarPermissoes;

            /** @var array<int, array<string, list<string>>> */
            public array $permissoes = [];

            /** @var list<int> */
            public array $moldura = [];

            /** @param array<string, int> $grupos */
            public function __construct(private readonly array $grupos)
            {
            }

            public function configurar(): void
            {
                $this->configurarPermissoes();
            }

            private function grupo(string $titulo): int
            {
                return $this->grupos[$titulo];
            }

            /** @param list<string> $acoes */
            private function permitir(string $ativoDoJoomla, array $acoes, int $grupo): void
            {
                $this->permissoes[$grupo][$ativoDoJoomla] = array_values(
                    array_unique([...($this->permissoes[$grupo][$ativoDoJoomla] ?? []), ...$acoes])
                );
            }

            /** @param list<int> $equipes */
            private function abrirMolduraDoPainel(array $equipes): void
            {
                $this->moldura = $equipes;
            }
        };
    }
}
