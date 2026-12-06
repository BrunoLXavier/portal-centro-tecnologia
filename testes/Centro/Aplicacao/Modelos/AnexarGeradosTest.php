<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Modelos;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\AnexarGerados;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\DocumentoGuardado;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\ModeloDeDocumento;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Testes\Centro\Apoio\ArquivosDosModelosEmMemoria;
use Testes\Centro\Apoio\GeradosEmMemoria;
use Testes\Centro\Apoio\ModelosEmMemoria;

final class AnexarGeradosTest extends TestCase
{
    private const CAMPO = 'fin007.documentos';

    #[TestDox('RN-155: só vai no envio o PDF da própria sessão, sem pedido, do mesmo formulário e campo')]
    public function testSoOsDaSessao(): void
    {
        $gerados = new GeradosEmMemoria();
        $gerados->gravar(self::gerado());
        $gerados->gravar(self::gerado(sessao: 'sessao-b'));
        $gerados->gravar(self::gerado(pedido: 7));
        $gerados->gravar(self::gerado(campo: 'outro.campo'));
        $gerados->gravar(self::gerado(formulario: 'acesso'));
        $gerados->gravar(self::gerado(modelo: 2));
        $gerados->gravar(self::gerado(modelo: 3));
        $anexar = self::anexar($gerados);

        $aceitos = $anexar->documentos('administrativo', [
            self::CAMPO => ['1', '2', '3', '4', '5', '6', '7', 'x', '99'],
            'outro.campo' => ['1'],
            'sem-lista' => '1',
            0 => ['1'],
        ], 'sessao-a');

        self::assertSame([self::CAMPO], array_keys($aceitos));
        self::assertSame([1], array_keys($aceitos[self::CAMPO]));
        self::assertSame('Prestação de contas, versão 1.pdf', $aceitos[self::CAMPO][1]->nomeOriginal());
    }

    #[TestDox('RN-157: depois do pedido gravado, os aceitos passam a ser do pedido e da conta')]
    public function testPrender(): void
    {
        $gerados = new GeradosEmMemoria();
        $gerados->gravar(self::gerado());
        $anexar = self::anexar($gerados);
        $anexar->prender($anexar->documentos('administrativo', [self::CAMPO => [1]], 'sessao-a'), 12, 5);
        self::assertSame([[1, 12, 5]], $gerados->anexados);
        self::assertSame(12, $gerados->documento(1)?->pedidoId);
    }

    private static function anexar(GeradosEmMemoria $gerados): AnexarGerados
    {
        $modelo = static fn (int $id, bool $publicado, bool $assinatura): ModeloDeDocumento => new ModeloDeDocumento(
            $id,
            'Prestação de contas',
            'administrativo',
            self::CAMPO,
            'w.docx',
            $assinatura,
            $publicado,
            []
        );

        return new AnexarGerados(
            new ModelosEmMemoria($modelo(1, true, false), $modelo(2, false, false), $modelo(3, true, true)),
            $gerados,
            new ArquivosDosModelosEmMemoria()
        );
    }

    private static function gerado(
        string $sessao = 'sessao-a',
        ?int $pedido = null,
        string $campo = self::CAMPO,
        string $formulario = 'administrativo',
        int $modelo = 1,
    ): DocumentoGuardado {
        return new DocumentoGuardado(
            0,
            $modelo,
            $formulario,
            $campo,
            $pedido,
            1,
            $sessao,
            null,
            [],
            [],
            'gerados/1.pdf',
            10,
            new DateTimeImmutable('2026-12-06 10:00')
        );
    }
}
