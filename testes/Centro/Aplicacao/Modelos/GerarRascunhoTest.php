<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Modelos;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\GerarDocumento;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\GerarRascunho;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\QuemGera;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\Marcador;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\ModeloDeDocumento;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\TipoDeMarcador;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Testes\Centro\Apoio\ArquivosDosModelosEmMemoria;
use Testes\Centro\Apoio\CifraDeTeste;
use Testes\Centro\Apoio\ConversorDeTeste;
use Testes\Centro\Apoio\GeradosEmMemoria;
use Testes\Centro\Apoio\ModelosEmMemoria;

final class GerarRascunhoTest extends TestCase
{
    private const VALORES = ['nome' => 'Pessoa de Exemplo', 'cpf' => '12345678909', 'data' => '2026-12-31'];

    private GeradosEmMemoria $gerados;

    private ArquivosDosModelosEmMemoria $arquivos;

    private ConversorDeTeste $conversor;

    protected function setUp(): void
    {
        $this->gerados = new GeradosEmMemoria();
        $this->arquivos = new ArquivosDosModelosEmMemoria();
        $this->conversor = new ConversorDeTeste();
    }

    #[TestDox('RN-156: gera o PDF preso à sessão, sem pedido, com os valores no formato do documento')]
    public function testGera(): void
    {
        $gerado = $this->gerar()->executar(1, self::VALORES, self::quem());
        self::assertTrue($gerado->gerado());
        self::assertSame(2, $gerado->paginas);
        self::assertFalse($gerado->pedeAssinatura);
        self::assertSame('31/12/2026', $this->conversor->valores['data']);
        $guardado = $this->gerados->documento($gerado->id);
        self::assertNotNull($guardado);
        self::assertNull($guardado->pedidoId);
        self::assertSame('sessao-a', $guardado->sessao);
        self::assertSame('acesso', $guardado->formulario);
        self::assertSame('biosseguranca.de_acordo', $guardado->campo);
        self::assertArrayHasKey($guardado->arquivo, $this->arquivos->pdfs);
    }

    #[TestDox('RN-157: o valor sensível fica cifrado; os comuns, em claro')]
    public function testCifra(): void
    {
        $gerado = $this->gerar()->executar(1, self::VALORES, self::quem());
        $guardado = $this->gerados->documento($gerado->id);
        self::assertNotNull($guardado);
        self::assertSame(['cpf' => (new CifraDeTeste())->cifrar('12345678909')], $guardado->cifrados);
        self::assertSame('Pessoa de Exemplo', $guardado->valores['nome']);
        self::assertArrayNotHasKey('cpf', $guardado->valores);
    }

    #[TestDox('RN-157: com valor sensível e sem a chave da cifra, não gera; sem valor sensível, gera')]
    public function testSemCifra(): void
    {
        $semChave = $this->gerar(new CifraDeTeste(false));
        self::assertTrue($semChave->executar(1, self::VALORES, self::quem())->falhou);
        self::assertTrue($semChave->executar(1, ['cpf' => ''] + self::VALORES, self::quem())->gerado());
    }

    #[TestDox('RN-156: modelo sem publicar, valor errado ou conversor fora do ar não geram nem guardam')]
    public function testNaoGera(): void
    {
        self::assertTrue($this->gerar()->executar(2, self::VALORES, self::quem())->falhou);
        self::assertSame(['nome'], array_keys($this->gerar()->executar(1, ['nome' => ''], self::quem())->erros));
        $this->conversor = new ConversorDeTeste(true);
        self::assertTrue($this->gerar()->executar(1, self::VALORES, self::quem())->falhou);
        self::assertSame([], $this->gerados->documentos);
    }

    #[TestDox('RN-156: até 20 gerações por sessão e 200 no site inteiro por hora')]
    public function testLimites(): void
    {
        $this->gerados = new GeradosEmMemoria(['sessao-a' => 19, '' => 199]);
        self::assertTrue($this->gerar()->executar(1, self::VALORES, self::quem())->gerado());
        $this->gerados = new GeradosEmMemoria(['sessao-a' => 20]);
        self::assertTrue($this->gerar()->executar(1, self::VALORES, self::quem())->limite);
        $this->gerados = new GeradosEmMemoria(['sessao-a' => 0, '' => 200]);
        self::assertTrue($this->gerar()->executar(1, self::VALORES, self::quem())->limite);
        self::assertSame(1, $this->conversor->conversoes, 'só a primeira, abaixo dos limites, chega ao conversor');
    }

    #[TestDox('RN-156: o número de páginas conta os objetos de página do PDF')]
    public function testPaginas(): void
    {
        self::assertSame(1, GerarRascunho::paginas('%PDF /Type /Pages'));
        self::assertSame(3, GerarRascunho::paginas('/Type /Page /Type/Page /Type  /Page /Type /Pages'));
    }

    private function gerar(?CifraDeTeste $cifra = null): GerarRascunho
    {
        $marcadores = [
            new Marcador('nome', 'Nome', 'Ajuda.', TipoDeMarcador::Texto, true),
            new Marcador('cpf', 'CPF', 'Ajuda.', TipoDeMarcador::Cpf, false, true),
            new Marcador('data', 'Data', 'Ajuda.', TipoDeMarcador::Data),
        ];
        $campo = 'biosseguranca.de_acordo';
        $modelos = new ModelosEmMemoria(
            new ModeloDeDocumento(1, 'Checklist', 'acesso', $campo, 'w.docx', false, true, $marcadores),
            new ModeloDeDocumento(2, 'Rascunho', 'acesso', 'outro.campo', 'w.docx', false, false, $marcadores),
        );

        return new GerarRascunho(
            $modelos,
            $this->gerados,
            new GerarDocumento($this->conversor, $this->conversor, $this->arquivos),
            $this->arquivos,
            $cifra ?? new CifraDeTeste()
        );
    }

    private static function quem(?int $dono = null): QuemGera
    {
        return new QuemGera('sessao-a', $dono, new DateTimeImmutable('2026-12-06 10:00'));
    }
}
