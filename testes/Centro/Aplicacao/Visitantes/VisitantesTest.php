<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Visitantes;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\ListaDeVisitantes;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\VisitanteAvulso;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class VisitantesTest extends TestCase
{
    #[TestDox('RN-98: lista vazia passa sem a ciência; cartão vazio é ignorado')]
    public function testListaVazia(): void
    {
        $lista = ListaDeVisitantes::doFormulario(['visitantes' => [['nome' => '', 'email' => '']]]);
        self::assertSame([], $lista->erros());
    }

    #[TestDox('RN-98: visitante sem e-mail é recusado no próprio cartão, e com visitante a ciência é obrigatória')]
    public function testVisitanteSemEmail(): void
    {
        $erros = ListaDeVisitantes::doFormulario([
            'visitantes' => [['nome' => 'Visitante A', 'email' => 'a@exemplo.invalid'], ['nome' => 'Visitante B']],
        ])->erros();
        self::assertArrayHasKey('visitantes.1.email', $erros);
        self::assertArrayNotHasKey('visitantes.0.email', $erros);
        self::assertArrayHasKey('visitantes_ciente', $erros);
    }

    #[TestDox('RN-98: CPF do visitante com dígito errado é recusado')]
    public function testCpfDoVisitante(): void
    {
        $erros = ListaDeVisitantes::doFormulario([
            'visitantes' => [['nome' => 'A', 'email' => 'a@exemplo.invalid', 'cpf' => '123.456.789-00']],
            'visitantes_ciente' => '1',
        ])->erros();
        self::assertArrayHasKey('visitantes.0.cpf', $erros);
    }

    #[TestDox('RN-103: o avulso exige nome, dia e horário e ponto focal; o e-mail é opcional')]
    public function testAvulso(): void
    {
        $erros = VisitanteAvulso::doFormulario(['nome' => '', 'dia' => '2026-12-10'])->erros();
        self::assertArrayHasKey('nome', $erros);
        self::assertArrayHasKey('dia', $erros);
        self::assertArrayHasKey('ponto_focal', $erros);
        $completo = VisitanteAvulso::doFormulario([
            'nome' => 'Avulso', 'dia' => '2026-12-10', 'hora' => '10:30', 'ponto_focal' => 'Recepção',
        ]);
        self::assertSame([], $completo->erros());
        self::assertEquals(new DateTimeImmutable('2026-12-10 10:30'), $completo->quando);
    }
}
