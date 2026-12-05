<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Formularios;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\AjustesDosFormularios;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\SolicitarManutencao;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\RegistroDeCatalogos;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\SalvarConfiguracao;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\TetoDoServidorAtual;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\TextosAjustados;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Ajuste;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TetoDoServidor;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TextoAjustado;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class SalvarTextosTest extends TestCase
{
    /** @var list<TextoAjustado>|null o que o salvar gravou; nulo quando não gravou nada */
    private ?array $gravados = null;

    #[TestDox('RN-121: os textos válidos são gravados, e o salvar devolve sem erro')]
    public function testGrava(): void
    {
        $textos = [
            self::texto('titulo', 'Peça uma manutenção'),
            self::texto('pedido_novo_texto', "Chegou um pedido de {tipo}.\n\nAbra: {link}"),
        ];
        self::assertSame([], $this->salvar($textos));
        self::assertSame($textos, $this->gravados);
    }

    #[TestDox('RN-122: marcador desconhecido recusa e nada é gravado, nem os outros textos')]
    public function testMarcadorDesconhecido(): void
    {
        $erros = $this->salvar([
            self::texto('titulo', 'Peça uma manutenção'),
            self::texto('pedido_novo_assunto', 'Pedido {numero_do_pedido}'),
        ]);
        self::assertSame(['texto.pedido_novo_assunto' => 'Este texto não aceita {numero_do_pedido}.'], $erros);
        self::assertNull($this->gravados);
    }

    #[TestDox('RN-124: texto do e-mail sem {link} recusa, também por requisição forjada')]
    public function testEmailSemLink(): void
    {
        $erros = $this->salvar([self::texto('pedido_novo_texto', 'Chegou um pedido de {tipo}.')]);
        self::assertSame(
            ['texto.pedido_novo_texto' => 'O e-mail precisa de {link}, para quem recebe chegar à ficha.'],
            $erros
        );
        self::assertNull($this->gravados);
    }

    #[TestDox('RN-121: texto de outro formulário recusa')]
    public function testTextoDeOutroFormulario(): void
    {
        $erros = $this->salvar([self::texto('faixa_prazo', 'Faltam {prazo_dias} dias.')]);
        self::assertSame(['texto.faixa_prazo' => 'Este texto não é deste formulário.'], $erros);
        self::assertNull($this->gravados);
    }

    #[TestDox('RN-121: sem texto mandado ("Voltar ao padrão" em todos), os mudados do formulário são apagados')]
    public function testVoltarAoPadrao(): void
    {
        self::assertSame([], $this->salvar([]));
        self::assertSame([], $this->gravados);
    }

    /**
     * @param list<TextoAjustado> $textos
     * @return array<string, string>
     */
    private function salvar(array $textos): array
    {
        $salvar = new SalvarConfiguracao(
            new RegistroDeCatalogos([SolicitarManutencao::catalogo()]),
            new class implements AjustesDosFormularios {
                public function doFormulario(string $formulario): array
                {
                    return [];
                }

                /** @param list<Ajuste> $ajustes */
                public function substituir(string $formulario, array $ajustes): void
                {
                }

                public function ultimaMudanca(string $formulario): ?Ajuste
                {
                    return null;
                }
            },
            new class implements TetoDoServidorAtual {
                public function ler(): TetoDoServidor
                {
                    return new TetoDoServidor(10 * 1024 * 1024, 60 * 1024 * 1024);
                }
            },
            $this->textosAjustados(),
        );

        return $salvar(SolicitarManutencao::CHAVE, [], $textos);
    }

    private function textosAjustados(): TextosAjustados
    {
        $gravar = function (array $textos): void {
            $this->gravados = $textos;
        };

        return new class ($gravar) implements TextosAjustados {
            /** @param \Closure(list<TextoAjustado>): void $gravar */
            public function __construct(private \Closure $gravar)
            {
            }

            public function doFormulario(string $formulario): array
            {
                return [];
            }

            /** @param list<TextoAjustado> $textos */
            public function substituir(string $formulario, array $textos): void
            {
                ($this->gravar)($textos);
            }

            public function ultimaMudanca(string $formulario): ?TextoAjustado
            {
                return null;
            }
        };
    }

    private static function texto(string $chave, string $texto): TextoAjustado
    {
        return new TextoAjustado($chave, $texto, new DateTimeImmutable('2026-12-05 10:00'), 1);
    }
}
