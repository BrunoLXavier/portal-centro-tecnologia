<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Modelos;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\AvisarDocumentoCorrigido;
use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\EnderecosDoFinanceiro;
use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\EnderecosDosAvisos;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\CorrigirDocumento;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\DocumentoGuardado;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\GerarDocumento;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\GerarRascunho;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\QuemGera;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\Marcador;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\ModeloDeDocumento;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\TipoDeMarcador;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Testes\Centro\Apoio\AnexosEmMemoria;
use Testes\Centro\Apoio\ArquivosDosModelosEmMemoria;
use Testes\Centro\Apoio\AvisosEmMemoria;
use Testes\Centro\Apoio\CifraDeTeste;
use Testes\Centro\Apoio\ConversorDeTeste;
use Testes\Centro\Apoio\GeradosEmMemoria;
use Testes\Centro\Apoio\ModelosEmMemoria;

final class CorrigirDocumentoTest extends TestCase
{
    private const CAMPO = 'biosseguranca.de_acordo';

    private GeradosEmMemoria $gerados;

    private AvisosEmMemoria $avisos;

    private AnexosEmMemoria $anexos;

    protected function setUp(): void
    {
        $this->gerados = new GeradosEmMemoria();
        $this->gerados->estado = 'em_analise';
        $this->avisos = new AvisosEmMemoria();
        $this->anexos = new AnexosEmMemoria();
        $this->gerados->gravar(new DocumentoGuardado(
            0,
            1,
            'acesso',
            self::CAMPO,
            30,
            1,
            'sessao-antiga',
            5,
            ['nome' => 'Pessoa de Exemplo'],
            ['cpf' => (new CifraDeTeste())->cifrar('12345678909')],
            'gerados/1.pdf',
            10,
            new DateTimeImmutable('2026-12-05 10:00')
        ));
    }

    #[TestDox('RN-158: só a conta dona, com o pedido aberto, vê os valores, com os sensíveis decifrados')]
    public function testValoresDaContaDona(): void
    {
        $corrigir = $this->corrigir(self::modelo());
        self::assertSame(['cpf' => '12345678909', 'nome' => 'Pessoa de Exemplo'], $corrigir->valores(1, 5));
        self::assertNull($corrigir->valores(1, 6));
        $this->gerados->estado = 'liberado';
        self::assertNull($corrigir->valores(1, 5));
        $this->gerados->estado = null;
        self::assertNull($corrigir->doDono(1, 5));
    }

    #[TestDox('RN-158: a correção entra no pedido como versão nova e avisa a equipe')]
    public function testVersaoNova(): void
    {
        $novo = $this->corrigir(self::modelo())->executar(1, self::valores(), self::quem(5));
        self::assertTrue($novo->gerado());
        self::assertSame([[2, 30, 5]], $this->gerados->anexados);
        self::assertSame(2, $this->gerados->documento(2)?->versao);
        self::assertSame(['Checklist, versão 2.pdf'], $this->anexos->nomes);
        self::assertSame(['acesso 30 seguranca@exemplo.invalid'], $this->avisos->corrigidos);
    }

    #[TestDox('RN-158: modelo que passou a pedir assinatura só gera o PDF para baixar, sem entrar no pedido')]
    public function testComAssinatura(): void
    {
        $novo = $this->corrigir(self::modelo(assinatura: true))->executar(1, self::valores(), self::quem(5));
        self::assertTrue($novo->pedeAssinatura);
        self::assertSame([], $this->gerados->anexados);
        self::assertSame([], $this->anexos->nomes);
        self::assertSame([], $this->avisos->corrigidos);
    }

    #[TestDox('RN-158: sem conta, outra conta ou modelo que mudou de campo, não corrige')]
    public function testRecusa(): void
    {
        self::assertTrue($this->corrigir(self::modelo())->executar(1, self::valores(), self::quem(null))->falhou);
        self::assertTrue($this->corrigir(self::modelo())->executar(1, self::valores(), self::quem(6))->falhou);
        $outroCampo = self::modelo(campo: 'outro.campo');
        self::assertTrue($this->corrigir($outroCampo)->executar(1, self::valores(), self::quem(5))->falhou);
        self::assertCount(1, $this->gerados->documentos);
    }

    private function corrigir(ModeloDeDocumento $modelo): CorrigirDocumento
    {
        $modelos = new ModelosEmMemoria($modelo);
        $arquivos = new ArquivosDosModelosEmMemoria();
        $conversor = new ConversorDeTeste();
        $cifra = new CifraDeTeste();
        $gerar = new GerarRascunho(
            $modelos,
            $this->gerados,
            new GerarDocumento($conversor, $conversor, $arquivos),
            $arquivos,
            $cifra
        );
        $aviso = new AvisarDocumentoCorrigido(
            $this->avisos,
            new EnderecosDosAvisos('', '', '', 'seguranca@exemplo.invalid'),
            new EnderecosDoFinanceiro('', [])
        );

        return new CorrigirDocumento($modelos, $this->gerados, $gerar, $arquivos, $this->anexos, $aviso, $cifra);
    }

    private static function modelo(bool $assinatura = false, string $campo = self::CAMPO): ModeloDeDocumento
    {
        return new ModeloDeDocumento(1, 'Checklist', 'acesso', $campo, 'w.docx', $assinatura, true, [
            new Marcador('nome', 'Nome', 'Ajuda.', TipoDeMarcador::Texto, true),
            new Marcador('cpf', 'CPF', 'Ajuda.', TipoDeMarcador::Cpf, false, true),
        ]);
    }

    /** @return array<string, string> */
    private static function valores(): array
    {
        return ['nome' => 'Pessoa de Exemplo', 'cpf' => '12345678909'];
    }

    private static function quem(?int $dono): QuemGera
    {
        return new QuemGera('sessao-nova', $dono, new DateTimeImmutable('2026-12-06 10:00'));
    }
}
