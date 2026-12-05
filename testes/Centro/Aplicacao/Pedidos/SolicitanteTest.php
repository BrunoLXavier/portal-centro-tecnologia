<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Pedidos;

use Firjan\Component\Centro\Administrator\Aplicacao\Pedidos\Solicitante;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class SolicitanteTest extends TestCase
{
    #[TestDox('RN-55: nome, unidade, cargo e e-mail são obrigatórios; telefone não')]
    public function testObrigatorios(): void
    {
        $erros = (new Solicitante(['nome' => ' ', 'unidade_id' => '', 'cargo_id' => '0', 'email' => '']))->erros();
        self::assertSame(['cargo_id', 'email', 'nome', 'unidade_id'], $this->chaves($erros));
        self::assertSame([], $this->solicitante()->erros());
    }

    #[TestDox('RN-55: na visita e no evento o nome vem do campo "demandante"')]
    public function testCampoDoNome(): void
    {
        $quem = new Solicitante(['unidade_id' => '3', 'cargo_id' => '4', 'email' => 'a@exemplo.invalid'], 'demandante');
        self::assertSame(['demandante'], array_keys($quem->erros()));
        self::assertSame('Pessoa Exemplo', $this->solicitante([], 'demandante')->paraColunas()['demandante']);
    }

    #[TestDox('RN-56: a unidade "Outra" pede o nome digitado, com até 150 caracteres')]
    public function testUnidadeOutra(): void
    {
        $sem = $this->solicitante(['unidade_id' => Solicitante::OUTRA, 'unidade_nome' => '']);
        $longa = $this->solicitante(['unidade_id' => Solicitante::OUTRA, 'unidade_nome' => str_repeat('x', 151)]);
        $com = $this->solicitante(['unidade_id' => Solicitante::OUTRA, 'unidade_nome' => 'Unidade nova']);
        self::assertSame(['unidade_nome'], array_keys($sem->erros()));
        self::assertSame(['unidade_nome'], array_keys($longa->erros()));
        self::assertSame([], $com->erros());
        self::assertNull($com->paraColunas()['unidade_id']);
        self::assertSame('Unidade nova', $com->paraColunas()['unidade_nome']);
    }

    #[TestDox('RN-24, RN-55: e-mail inválido e telefone acima de 30 caracteres são recusados; telefone vazio é nulo')]
    public function testEmailETelefone(): void
    {
        $erros = $this->solicitante(['email' => 'pessoa@', 'telefone' => str_repeat('9', 31)])->erros();
        self::assertSame(['email', 'telefone'], $this->chaves($erros));
        self::assertNull($this->solicitante()->paraColunas()['telefone']);
        self::assertNull($this->solicitante()->paraColunas()['unidade_nome']);
    }

    /** @param array<string, mixed> $campos */
    private function solicitante(array $campos = [], string $campoDoNome = 'nome'): Solicitante
    {
        return new Solicitante($campos + [
            $campoDoNome => 'Pessoa Exemplo',
            'unidade_id' => '3',
            'cargo_id' => '4',
            'email' => 'pessoa@exemplo.invalid',
            'telefone' => '',
        ], $campoDoNome);
    }

    /**
     * @param array<string, string> $erros
     * @return list<string>
     */
    private function chaves(array $erros): array
    {
        $chaves = array_keys($erros);
        sort($chaves);

        return $chaves;
    }
}
