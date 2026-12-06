<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Modelos;

use Firjan\Component\Centro\Administrator\Dominio\Modelos\Marcador;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\ModeloDeDocumento;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class ModeloDeDocumentoTest extends TestCase
{
    #[TestDox('RN-153: só publica com nome e ajuda em todos os marcadores')]
    public function testPublicar(): void
    {
        $pronto = new Marcador('nome', 'Nome', 'Seu nome completo.');
        $semAjuda = new Marcador('data', 'Data', ' ');
        self::assertTrue(self::modelo([$pronto])->podePublicar());
        $modelo = self::modelo([$pronto, $semAjuda, new Marcador('valor')]);
        self::assertFalse($modelo->podePublicar());
        self::assertSame(['data', 'valor'], $modelo->aConfigurar());
    }

    #[TestDox('RN-153: o Word novo mantém a configuração dos que continuam e tira os que saíram')]
    public function testWordNovoSemMarcadorNovo(): void
    {
        $modelo = self::modelo([new Marcador('nome', 'Nome', 'Ajuda.'), new Marcador('data', 'Data', 'Ajuda.')]);
        $novo = $modelo->comWordNovo('modelos/novo.docx', ['data', 'data']);
        self::assertSame('modelos/novo.docx', $novo->arquivo);
        self::assertTrue($novo->publicado);
        self::assertCount(1, $novo->marcadores);
        $data = $novo->marcador('data');
        self::assertNotNull($data);
        self::assertSame('Data', $data->nome);
        self::assertSame(0, $data->ordem);
        self::assertNull($novo->marcador('nome'));
    }

    #[TestDox('RN-153: marcador novo no Word entra a configurar e despublica o modelo')]
    public function testWordNovoComMarcadorNovo(): void
    {
        $novo = self::modelo([new Marcador('nome', 'Nome', 'Ajuda.')])->comWordNovo('w.docx', ['nome', 'cargo']);
        self::assertFalse($novo->publicado);
        self::assertSame(['cargo'], $novo->aConfigurar());
        self::assertSame(1, $novo->marcador('cargo')?->ordem);
    }

    /** @param list<Marcador> $marcadores */
    private static function modelo(array $marcadores): ModeloDeDocumento
    {
        return new ModeloDeDocumento(1, 'Ficha', 'administrativo', 'bloco.campo', 'w.docx', false, true, $marcadores);
    }
}
