<?php

declare(strict_types=1);

namespace Testes\Centro\Infra\Opcoes;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use SimpleXMLElement;

/**
 * As opções do com_centro divididas pelas telas (RN-170, ADR 0012): os arquivos forms/opcoes_<assunto>.xml são a fonte
 * dos campos, e o config.xml do Joomla fica só com Permissões.
 */
final class OpcoesDasTelasTest extends TestCase
{
    private const COMPONENTE = __DIR__ . '/../../../../extensoes/centro/com_centro/administrator';

    private const ASSUNTOS = [
        'visitas', 'manutencao', 'acesso', 'visitantes', 'administrativo', 'noticias', 'formularios',
    ];

    /** Chaves da configuração global ou do tema, lidas nos mesmos arquivos que leem as opções do com_centro. */
    private const DE_FORA = ['logo', 'offset', 'site', 'sitename'];

    #[TestDox('RN-170: há um arquivo de opções por tela do botão Opções, e só esses')]
    public function testUmArquivoPorTela(): void
    {
        $arquivos = array_map(
            static fn (string $caminho): string => basename($caminho, '.xml'),
            glob(self::COMPONENTE . '/forms/opcoes_*.xml') ?: []
        );
        $esperados = array_map(static fn (string $assunto): string => "opcoes_{$assunto}", self::ASSUNTOS);
        sort($arquivos);
        sort($esperados);

        self::assertSame($esperados, $arquivos);
        self::assertStringContainsString(
            "'" . implode("', '", self::ASSUNTOS) . "'",
            (string) file_get_contents(self::COMPONENTE . '/src/Helper/OpcoesDaTela.php'),
            'a lista do helper é a mesma, na mesma ordem'
        );
    }

    #[TestDox('RN-170: nenhuma opção aparece em duas telas, porque cada painel grava só as dele')]
    public function testCadaOpcaoEmUmaTela(): void
    {
        $campos = array_merge(...array_values($this->camposPorTela()));

        self::assertSame(array_values(array_unique($campos)), $campos);
    }

    #[TestDox('RN-170: toda opção que o código lê está no arquivo de alguma tela')]
    public function testOpcoesLidasTemCampo(): void
    {
        $campos = array_merge(...array_values($this->camposPorTela()));
        $semCampo = array_filter($this->chavesLidas(), static function (string $chave) use ($campos): bool {
            if (str_ends_with($chave, '_')) {
                return preg_grep('/^' . preg_quote($chave, '/') . '/', $campos) === [];
            }

            return !\in_array($chave, $campos, true);
        });

        self::assertNotEmpty($this->chavesLidas());
        self::assertSame([], array_values($semCampo));
    }

    #[TestDox('RN-170: a tela de opções do Joomla fica só com Permissões')]
    public function testConfigSoComPermissoes(): void
    {
        $config = new SimpleXMLElement((string) file_get_contents(self::COMPONENTE . '/config.xml'));
        $campos = array_map(
            static fn (SimpleXMLElement $campo): string => (string) $campo['name'],
            $config->xpath('//field') ?: []
        );

        self::assertSame(['rules'], $campos);
    }

    /** @return array<string, list<string>> os nomes dos campos de cada tela */
    private function camposPorTela(): array
    {
        $porTela = [];
        foreach (self::ASSUNTOS as $assunto) {
            $xml = new SimpleXMLElement((string) file_get_contents(self::COMPONENTE . "/forms/opcoes_{$assunto}.xml"));
            $porTela[$assunto] = array_map(
                static fn (SimpleXMLElement $campo): string => (string) $campo['name'],
                $xml->xpath('//fieldset/field') ?: []
            );
        }

        return $porTela;
    }

    /** @return list<string> as chaves lidas com ->get('...') nos arquivos que abrem as opções do com_centro */
    private function chavesLidas(): array
    {
        $chaves = [];
        $pastas = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(dirname(self::COMPONENTE, 2)));
        foreach ($pastas as $arquivo) {
            if ($arquivo->getExtension() !== 'php' || str_contains($arquivo->getPathname(), '/vendor/')) {
                continue;
            }
            $codigo = (string) file_get_contents($arquivo->getPathname());
            if (!str_contains($codigo, "getParams('com_centro')")) {
                continue;
            }
            preg_match_all("/->get\\('([a-z0-9_]+)'/", $codigo, $achadas);
            $chaves = [...$chaves, ...$achadas[1]];
        }

        return array_values(array_diff(array_unique($chaves), self::DE_FORA));
    }
}
