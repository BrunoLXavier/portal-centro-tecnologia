<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Predio;

use Firjan\Component\Centro\Administrator\Dominio\Predio\CargoDeGestor;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class CargoDeGestorTest extends TestCase
{
    #[TestDox('RN-145: Coordenador e Gerente são reservados, sem diferença de maiúsculas e espaços')]
    public function testReservados(): void
    {
        self::assertTrue(CargoDeGestor::reservado('Coordenador'));
        self::assertTrue(CargoDeGestor::reservado(' gerente '));
        self::assertTrue(CargoDeGestor::reservado('COORDENADOR'));
        self::assertFalse(CargoDeGestor::reservado('Analista'));
        self::assertFalse(CargoDeGestor::reservado('Coordenadora de projetos'));
    }
}
