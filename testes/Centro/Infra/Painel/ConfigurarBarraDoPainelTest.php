<?php

declare(strict_types=1);

namespace Testes\Centro\Infra\Painel;

use Firjan\Plugin\Console\Centro\Comando\ConfigurarBarraDoPainel;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Testes\Centro\Apoio\JoomlaMinimo\BancoEmSqlite;

/**
 * A barra do painel no visual do site (RN-189, RF-79): o centro:configurar despublica, uma vez, só os módulos da
 * posição "status" do painel que saem da barra.
 */
final class ConfigurarBarraDoPainelTest extends TestCase
{
    private const PLUGIN = __DIR__ . '/../../../../extensoes/centro/plg_console_centro';

    private BancoEmSqlite $banco;

    public static function setUpBeforeClass(): void
    {
        \defined('_JEXEC') || \define('_JEXEC', 1);
        require_once __DIR__ . '/../../Apoio/JoomlaMinimo/ParameterType.php';
        require_once __DIR__ . '/../../Apoio/JoomlaMinimo/Registry.php';
        require_once self::PLUGIN . '/src/Comando/ConfigurarBarraDoPainel.php';
    }

    protected function setUp(): void
    {
        $this->banco = new BancoEmSqlite();
        $this->banco->pdo->exec(
            'CREATE TABLE j_modules (id INTEGER PRIMARY KEY, module TEXT, position TEXT, client_id INT, published INT)'
        );
        $modulos = [
            ['mod_guidedtours', 'status', 1], ['mod_version', 'status', 1],
            ['mod_post_installation_messages', 'status', 1], ['mod_messages', 'status', 1],
            ['mod_multilangstatus', 'status', 1], ['mod_frontend', 'status', 1], ['mod_user', 'status', 1],
            ['mod_loginsupport', 'status', 1], ['mod_menu', 'menu', 1], ['mod_title', 'title', 1],
            ['mod_version', 'cpanel', 1], ['mod_user', 'status', 0],
        ];
        $gravar = $this->banco->pdo->prepare(
            'INSERT INTO j_modules (module, position, client_id, published) VALUES (?, ?, ?, 1)'
        );
        foreach ($modulos as $modulo) {
            $gravar->execute($modulo);
        }
    }

    #[TestDox('RN-189: despublica só os módulos da barra que saem dela, na posição status do painel')]
    public function testDespublicaSoOsDaLista(): void
    {
        $comando = $this->comando('{}');

        $comando->ajustar();

        self::assertSame(
            [
                'mod_frontend', 'mod_guidedtours', 'mod_messages', 'mod_multilangstatus',
                'mod_post_installation_messages', 'mod_user', 'mod_version',
            ],
            $this->modulos('published = 0')
        );
        self::assertSame(
            ['mod_loginsupport', 'mod_menu', 'mod_title', 'mod_user', 'mod_version'],
            $this->modulos('published = 1'),
            'Os outros módulos do painel, os da posição cpanel e os do site continuam publicados.'
        );
        self::assertSame(['painel_barra_ajustada' => 1], $comando->parametrosGravados);
    }

    #[TestDox('RN-189: com a marca gravada, não mexe no que a administração republicou')]
    public function testNaoRepeteComAMarca(): void
    {
        $comando = $this->comando('{"painel_barra_ajustada":1}');

        $comando->ajustar();

        self::assertSame([], $this->modulos('published = 0'));
        self::assertSame([], $comando->parametrosGravados);
    }

    /** @return list<string> */
    private function modulos(string $condicao): array
    {
        $consulta = $this->banco->pdo->query("SELECT module FROM j_modules WHERE {$condicao} ORDER BY module");

        return $consulta === false ? [] : $consulta->fetchAll(\PDO::FETCH_COLUMN);
    }

    private function comando(string $opcoes): object
    {
        return new class ($this->banco, $opcoes) {
            use ConfigurarBarraDoPainel;

            /** @var array<string, int|string> */
            public array $parametrosGravados = [];

            public function __construct(public readonly BancoEmSqlite $banco, public readonly string $opcoes)
            {
            }

            public function ajustar(): void
            {
                $this->ajustarBarraDoPainel();
            }

            /** @param array<string, int|string> $chave */
            public function extensao(array $chave): object
            {
                return (object) ['params' => $chave['element'] === 'com_centro' ? $this->opcoes : '{}'];
            }

            /** @param array<string, int|string> $parametros */
            public function ajustarParametros(string $componente, array $parametros): void
            {
                $this->parametrosGravados = $componente === 'com_centro' ? $parametros : [];
            }
        };
    }
}
