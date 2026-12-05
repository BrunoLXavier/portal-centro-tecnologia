<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Administrativo;

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\EstadoAdministrativo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\MudancaDeEstadoDoAdministrativo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\RegraDosAnexos;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class EstadosETiposTest extends TestCase
{
    #[TestDox('RN-110: "aguardando correção" sem o texto para quem pediu não vale')]
    public function testAguardandoCorrecaoExigeTexto(): void
    {
        $this->expectException(InvalidArgumentException::class);
        MudancaDeEstadoDoAdministrativo::para(EstadoAdministrativo::AguardandoCorrecao, '  ');
    }

    #[TestDox('RN-110: em "concluído", o texto é descartado')]
    public function testConcluidoSemTexto(): void
    {
        self::assertNull(MudancaDeEstadoDoAdministrativo::para(EstadoAdministrativo::Concluido, 'x')->texto);
    }

    #[TestDox('RF-60: "abertos" junta recebido, em andamento e aguardando correção')]
    public function testAbertos(): void
    {
        $abertos = array_filter(EstadoAdministrativo::cases(), static fn ($estado): bool => $estado->aberto());
        self::assertCount(3, $abertos);
        self::assertFalse(EstadoAdministrativo::NaoAtendido->aberto());
    }

    #[TestDox('RN-112: cada tipo vai para a equipe do aviso')]
    public function testEquipes(): void
    {
        self::assertSame('protocolo', TipoAdministrativo::Correios->equipe());
        self::assertSame('pagamentos', TipoAdministrativo::PrestacaoContas->equipe());
        self::assertSame('compras', TipoAdministrativo::CompraDireta->equipe());
        self::assertSame('viagens', TipoAdministrativo::Viagens->equipe());
    }

    #[TestDox('RN-109: arquivo de 11 MB ou que não é PDF, imagem nem Office é recusado')]
    public function testAnexos(): void
    {
        self::assertNull(RegraDosAnexos::recusa('application/pdf', 1024));
        self::assertNotNull(RegraDosAnexos::recusa('application/pdf', 11 * 1024 * 1024));
        self::assertNotNull(RegraDosAnexos::recusa('application/x-dosexec', 1024));
    }
}
