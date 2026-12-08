<?php

declare(strict_types=1);

namespace Testes\Centro\Infra\Painel;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Contraste do tema do painel nos dois modos (RN-194, RN-83): o ferramentas/contraste.php confere os pares de cor das
 * variáveis --centro-* do user.css do atum_centro.
 */
final class ContrasteDoPainelTest extends TestCase
{
    private const FERRAMENTA = __DIR__ . '/../../../../ferramentas/contraste.php';

    #[TestDox('RN-194: todos os pares de cor do painel passam de 4,5:1 no claro e no escuro')]
    public function testTemaDoPainelPassa(): void
    {
        [$saida, $codigo] = $this->conferir();

        self::assertSame(0, $codigo, $saida);
        self::assertStringNotContainsString('FALHA', $saida);
        self::assertMatchesRegularExpression('~^ok +claro ~m', $saida);
        self::assertMatchesRegularExpression('~^ok +escuro ~m', $saida);
    }

    #[TestDox('RN-194: uma cor escura forçada no modo escuro reprova a conferência')]
    public function testCorRuimNoEscuroReprova(): void
    {
        $css = (string) file_get_contents(__DIR__ . '/../../../../extensoes/centro/atum_centro/media/css/user.css');
        $css .= "\n:root:root[data-color-scheme=\"dark\"]{--centro-texto:#1b2a4a}\n";
        $arquivo = tempnam(sys_get_temp_dir(), 'contraste');
        file_put_contents((string) $arquivo, $css);

        try {
            [$saida, $codigo] = $this->conferir((string) $arquivo);
        } finally {
            unlink((string) $arquivo);
        }

        self::assertSame(1, $codigo);
        self::assertMatchesRegularExpression('~^FALHA escuro .* texto sobre fundo~m', $saida);
    }

    /** @return array{string, int} */
    private function conferir(string $css = ''): array
    {
        $comando = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(self::FERRAMENTA)
            . ($css === '' ? '' : ' ' . escapeshellarg($css));
        exec($comando . ' 2>&1', $linhas, $codigo);

        return [implode("\n", $linhas), $codigo];
    }
}
