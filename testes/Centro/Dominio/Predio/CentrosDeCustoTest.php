<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Predio;

use Firjan\Component\Centro\Administrator\Dominio\Predio\CentrosDeCusto;
use Firjan\Component\Centro\Administrator\Dominio\Predio\LigacaoDeCentroDeCusto;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class CentrosDeCustoTest extends TestCase
{
    private CentrosDeCusto $centros;

    protected function setUp(): void
    {
        $this->centros = new CentrosDeCusto([
            new LigacaoDeCentroDeCusto(11, 1),
            new LigacaoDeCentroDeCusto(12, 1),
            new LigacaoDeCentroDeCusto(13, null, 5),
            new LigacaoDeCentroDeCusto(11, null, 5),
            new LigacaoDeCentroDeCusto(14, 2),
        ]);
    }

    #[TestDox('RN-135: os centros de uma unidade são só os ligados a ela, sem os das coordenações')]
    public function testDaUnidade(): void
    {
        self::assertSame([11, 12], $this->centros->de(1));
        self::assertSame([14], $this->centros->de(2));
        self::assertSame([], $this->centros->de(null));
    }

    #[TestDox('RN-135: os centros de uma coordenação são os ligados à coordenação')]
    public function testDaCoordenacao(): void
    {
        self::assertSame([13, 11], $this->centros->de(1, 5));
        self::assertSame([], $this->centros->de(1, 6));
    }

    #[TestDox('RN-135: cada centro diz as unidades e as coordenações a que está ligado')]
    public function testPorOpcao(): void
    {
        self::assertSame([
            11 => ['unidades' => [1], 'coordenacoes' => [5]],
            12 => ['unidades' => [1], 'coordenacoes' => []],
            13 => ['unidades' => [], 'coordenacoes' => [5]],
            14 => ['unidades' => [2], 'coordenacoes' => []],
        ], $this->centros->porOpcao());
    }
}
