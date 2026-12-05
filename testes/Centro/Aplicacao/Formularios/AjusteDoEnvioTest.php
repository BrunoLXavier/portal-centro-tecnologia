<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Formularios;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\AjusteDoEnvio;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\PedirVisita;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\Solicitante;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Ajuste;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\ConfiguracaoEfetiva;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TetoDoServidor;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class AjusteDoEnvioTest extends TestCase
{
    private const HOJE = 'Mensagem de hoje.';

    #[TestDox('RN-120 (foco 1): sem ajuste salvo, os campos e os erros do envio ficam como hoje')]
    public function testSemAjuste(): void
    {
        $envio = self::envio([], []);
        $campos = ['dados_contabeis' => 'x', 'telefone' => '21 0000-0000'];
        self::assertSame($campos, $envio->semDesligados($campos));
        self::assertSame(['area_interesse_id' => self::HOJE], $envio->erros(['area_interesse_id' => self::HOJE], []));
    }

    #[TestDox('RN-120 (foco 3): valor forjado de campo desligado some, também no Solicitante')]
    public function testForjado(): void
    {
        $envio = self::envio(
            [self::ajuste('apoio', 'dados_contabeis', aparece: false)],
            [self::ajuste(Solicitante::CHAVE, 'telefone', aparece: false)],
        );
        $campos = $envio->semDesligados(['dados_contabeis' => 'forjado', 'telefone' => 'forjado', 'pessoas' => '5']);
        self::assertSame(['pessoas' => '5'], $campos);
        self::assertFalse($envio->aparece('dados_contabeis'));
    }

    #[TestDox('RN-120: obrigatório tirado perde a mensagem de hoje; obrigatório novo ganha a da configuração')]
    public function testObrigatorio(): void
    {
        $envio = self::envio([
            self::ajuste('a_visita', 'area_interesse_id', obrigatorio: false),
            self::ajuste('apoio', 'alimentacao_id', obrigatorio: true),
        ], []);
        $vazios = ['area_interesse_id' => '', 'alimentacao_id' => ''];
        $erros = $envio->erros(['area_interesse_id' => self::HOJE], $vazios);
        self::assertArrayNotHasKey('area_interesse_id', $erros);
        self::assertArrayHasKey('alimentacao_id', $erros);
    }

    #[TestDox('RN-120: quando o padrão e o ajuste recusam, vale a mensagem de hoje')]
    public function testOsDoisRecusam(): void
    {
        $envio = self::envio([self::ajuste('a_visita', 'area_interesse_id', rotulo: 'Área')], []);
        $erros = $envio->erros(['area_interesse_id' => self::HOJE], ['area_interesse_id' => '']);
        self::assertSame(['area_interesse_id' => self::HOJE], $erros);
    }

    /**
     * @param list<Ajuste> $daVisita
     * @param list<Ajuste> $doSolicitante
     */
    private static function envio(array $daVisita, array $doSolicitante): AjusteDoEnvio
    {
        $teto = new TetoDoServidor(10 * 1024 * 1024, 60 * 1024 * 1024);
        $solicitante = ConfiguracaoEfetiva::de(Solicitante::catalogo(), [], $doSolicitante, $teto);

        return new AjusteDoEnvio(
            ConfiguracaoEfetiva::de(PedirVisita::catalogo(), [Solicitante::CHAVE => $solicitante], $daVisita, $teto)
        );
    }

    private static function ajuste(
        string $bloco,
        string $campo,
        ?string $rotulo = null,
        ?bool $aparece = null,
        ?bool $obrigatorio = null,
    ): Ajuste {
        return new Ajuste(
            $bloco,
            $campo,
            $rotulo,
            null,
            $aparece,
            $obrigatorio,
            null,
            null,
            new DateTimeImmutable('2026-12-05 13:30:00'),
            1
        );
    }
}
