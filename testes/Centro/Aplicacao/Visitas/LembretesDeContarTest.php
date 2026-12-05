<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DispensarLembrete;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Lembrete;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\LembretesDeContar;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\RepositorioDeLembretes;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\NaturezaPedido;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class LembretesDeContarTest extends TestCase
{
    private const DONA = 7;

    /** @var RepositorioDeLembretes&object{pendentes: array<int, Lembrete>, dispensados: array<int, DateTimeImmutable>} */
    private RepositorioDeLembretes $repositorio;

    protected function setUp(): void
    {
        $this->repositorio = new class (self::DONA) implements RepositorioDeLembretes {
            /** @var array<int, Lembrete> */
            public array $pendentes = [];
            /** @var array<int, DateTimeImmutable> */
            public array $dispensados = [];

            public function __construct(private readonly int $dona)
            {
            }

            public function pendentesDaConta(int $contaId): array
            {
                return $contaId === $this->dona
                    ? array_values(array_diff_key($this->pendentes, $this->dispensados))
                    : [];
            }

            public function dispensar(int $contaId, int $visitaId, DateTimeImmutable $quando): bool
            {
                if ($contaId !== $this->dona || !isset($this->pendentes[$visitaId])) {
                    return false;
                }
                $this->dispensados[$visitaId] = $quando;

                return true;
            }
        };
        $this->repositorio->pendentes[10] = new Lembrete(
            10,
            NaturezaPedido::Evento,
            'Semana de inovação',
            new DateTimeImmutable('2026-12-04 12:00')
        );
    }

    #[TestDox('RN-54: quem pediu entrando vê o lembrete; pedido sem login não tem lembrete')]
    public function testDaConta(): void
    {
        $lembretes = new LembretesDeContar($this->repositorio);
        $ids = array_map(static fn (Lembrete $l): int => $l->visitaId, $lembretes->daConta(self::DONA));
        self::assertSame([10], $ids);
        self::assertSame([], $lembretes->daConta(0));
    }

    #[TestDox('RN-54: dispensar tira o lembrete, guarda o instante e só vale para a dona do pedido')]
    public function testDispensar(): void
    {
        $dispensar = new DispensarLembrete($this->repositorio, new RelogioFixo('2026-12-07 10:00'));
        self::assertFalse($dispensar->executar(8, 10), 'outra conta');
        self::assertFalse($dispensar->executar(0, 10));
        self::assertFalse($dispensar->executar(self::DONA, 0));
        self::assertTrue($dispensar->executar(self::DONA, 10));
        self::assertSame('2026-12-07 10:00', $this->repositorio->dispensados[10]->format('Y-m-d H:i'));
        self::assertSame([], (new LembretesDeContar($this->repositorio))->daConta(self::DONA));
    }
}
