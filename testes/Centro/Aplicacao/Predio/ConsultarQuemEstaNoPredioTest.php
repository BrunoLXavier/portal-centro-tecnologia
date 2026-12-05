<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Predio;

use Firjan\Component\Centro\Administrator\Aplicacao\Predio\ConsultarQuemEstaNoPredio;
use Firjan\Component\Centro\Administrator\Aplicacao\Predio\RepositorioDoPredio;
use Firjan\Component\Centro\Administrator\Dominio\Predio\Coordenador;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Testes\Centro\Apoio\PredioEmMemoria;

final class ConsultarQuemEstaNoPredioTest extends TestCase
{
    #[TestDox('RN-141: coordenações sob a unidade com os seus gestores; os sem coordenação no fim; gestor em duas')]
    public function testAgrupaPorCoordenacao(): void
    {
        $tela = (new ConsultarQuemEstaNoPredio($this->repositorio()))->executar(true);

        self::assertCount(2, $tela);
        [$primeira, $segunda] = $tela;
        self::assertSame(['QV Exemplo', 'CBT Exemplo', 'SUS Exemplo'], array_column($primeira->coordenacoes, 'nome'));
        self::assertSame([1], $this->ids($primeira->coordenacoes[0]['gestores']));
        self::assertSame([1, 2], $this->ids($primeira->coordenacoes[1]['gestores']));
        self::assertSame([], $primeira->coordenacoes[2]['gestores']);
        self::assertSame([3], $this->ids($primeira->coordenadores));
        self::assertSame([], $segunda->coordenacoes);
        self::assertSame([4], $this->ids($segunda->coordenadores));
    }

    #[TestDox('RN-42: sem login, os gestores das coordenações aparecem sem o ramal')]
    public function testSemLoginSemRamal(): void
    {
        $tela = (new ConsultarQuemEstaNoPredio($this->repositorio()))->executar(false);

        self::assertSame('', $tela[0]->coordenacoes[0]['gestores'][0]->ramal);
    }

    /**
     * @param list<Coordenador> $gestores
     * @return list<int>
     */
    private function ids(array $gestores): array
    {
        return array_map(static fn (Coordenador $gestor): int => $gestor->id, $gestores);
    }

    private function repositorio(): RepositorioDoPredio
    {
        return new PredioEmMemoria();
    }
}
