<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Fichas;

use Firjan\Component\Centro\Administrator\Dominio\Fichas\LinhaDoTempo;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class LinhaDoTempoTest extends TestCase
{
    #[TestDox('RN-168: os momentos saem do mais antigo ao mais novo, com as correções entre eles')]
    public function testEmOrdem(): void
    {
        $tempo = LinhaDoTempo::ordenar([
            ['2026-12-05 10:00:00', 'chegou'],
            ['2026-12-05 12:00:00', 'aberto'],
            ['2026-12-06 09:00:00', 'concluído'],
            ['2026-12-05 15:30:00', 'correção'],
        ]);

        self::assertSame(['chegou', 'aberto', 'correção', 'concluído'], array_column($tempo, 1));
        self::assertSame('2026-12-05 15:30:00', $tempo[2][0]);
    }

    #[TestDox('RN-168: momento sem instante (ainda não aberto, estado nunca mudado) fica de fora')]
    public function testSoOsGuardados(): void
    {
        $tempo = LinhaDoTempo::ordenar([
            ['2026-12-05 10:00:00', 'chegou'],
            ['', 'aberto'],
            [null, 'estado'],
        ]);

        self::assertSame([['2026-12-05 10:00:00', 'chegou']], $tempo);
    }
}
