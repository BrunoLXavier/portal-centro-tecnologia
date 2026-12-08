<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Visitantes;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\PorOrganizacao;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\VisitanteDoDia;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class PorOrganizacaoTest extends TestCase
{
    #[TestDox('RN-182: agrupa pela organização na ordem em que aparece, sem olhar a caixa, e os sem ela no fim')]
    public function testAgrupar(): void
    {
        $grupos = PorOrganizacao::agrupar([
            $this->visitante('Ana', 'Empresa A'),
            $this->visitante('Bia', ''),
            $this->visitante('Caio', 'Escola B'),
            $this->visitante('Davi', ' empresa a '),
        ]);

        self::assertSame(
            [['Empresa A', ['Ana', 'Davi']], ['Escola B', ['Caio']], ['', ['Bia']]],
            array_map(
                static fn (array $grupo): array => [$grupo[0], array_map(
                    static fn (VisitanteDoDia $visitante): string => $visitante->nome,
                    $grupo[1]
                )],
                $grupos
            )
        );
    }

    #[TestDox('RN-182: sem visitantes, nenhum grupo')]
    public function testVazio(): void
    {
        self::assertSame([], PorOrganizacao::agrupar([]));
    }

    private function visitante(string $nome, string $empresa): VisitanteDoDia
    {
        return new VisitanteDoDia(
            new DateTimeImmutable('2026-12-10 09:00'),
            $nome,
            strtolower($nome) . '@exemplo.invalid',
            $empresa,
            15,
            'visita',
            'Sala Conecta',
            'Ponto Focal',
            null,
        );
    }
}
