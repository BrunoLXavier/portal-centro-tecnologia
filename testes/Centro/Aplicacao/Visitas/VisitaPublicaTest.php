<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\VisitaPublica;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;

final class VisitaPublicaTest extends TestCase
{
    #[TestDox('RN-18: VisitaPublica não tem nome, cargo, e-mail nem observações')]
    public function testSoCamposPublicos(): void
    {
        $propriedades = array_map(
            static fn (ReflectionProperty $propriedade): string => $propriedade->getName(),
            (new ReflectionClass(VisitaPublica::class))->getProperties()
        );
        sort($propriedades);
        $esperadas = [
            'areaDeInteresse', 'conflito', 'dias', 'intervalo', 'laboratorios', 'natureza', 'nomeDoEvento', 'objetivo',
            'organizacao', 'organizacoes', 'publicos', 'sala', 'tipo', 'unidade',
        ];
        self::assertSame($esperadas, $propriedades);
    }

    #[TestDox('RN-17: comConflito marca o conflito sem mudar o resto')]
    public function testComConflito(): void
    {
        $intervalo = new Intervalo(
            new DateTimeImmutable('2026-12-10 14:30'),
            new DateTimeImmutable('2026-12-10 17:00')
        );
        $visita = (new VisitaPublica(
            $intervalo,
            'Empresa A e Empresa B',
            'Sala Conecta, 5º andar',
            false,
            ['Empresa A', 'Empresa B'],
            'Visita técnica',
            'Reunião de projeto',
            'Instituto de exemplo',
        ))->comConflito();
        self::assertTrue($visita->conflito);
        self::assertSame(['Empresa A', 'Empresa B'], $visita->organizacoes);
        self::assertSame('Instituto de exemplo', $visita->unidade);
        self::assertSame('Sala Conecta, 5º andar', $visita->sala);
        self::assertSame($intervalo, $visita->intervalo);
    }
}
