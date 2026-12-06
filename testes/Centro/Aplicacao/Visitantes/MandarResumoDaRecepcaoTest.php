<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Visitantes;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\CpfGuardado;
use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\PedidoDeAcesso;
use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\AvisoPorEmail;
use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\EnderecosDosAvisos;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\CodigoGuardado;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\MandarResumoDaRecepcao;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\RepositorioDeVisitantes;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\VisitanteAvulso;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\VisitanteDoDia;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Testes\Centro\Apoio\RelogioParado;

final class MandarResumoDaRecepcaoTest extends TestCase
{
    /** @var list<array{int, int, string}> visitantes, pedidos e destinatário de cada resumo mandado */
    private array $mandados = [];

    #[TestDox('RN-104: na hora marcada, manda a contagem de visitantes e de pedidos, sem nomes')]
    public function testManda(): void
    {
        $doDia = [$this->visitante(15), $this->visitante(15), $this->visitante(null)];
        $resumo = $this->resumo('2026-12-10 07:15', $doDia);
        self::assertSame(3, $resumo->executar(7));
        self::assertSame([[3, 1, 'recepcao@exemplo.invalid']], $this->mandados);
    }

    #[TestDox('RN-104: fora da hora marcada, ou em dia sem visitantes, não manda nada')]
    public function testNaoManda(): void
    {
        self::assertSame(0, $this->resumo('2026-12-10 08:15', [$this->visitante(15)])->executar(7));
        self::assertSame(0, $this->resumo('2026-12-10 07:15', [])->executar(7));
        self::assertSame([], $this->mandados);
    }

    /** @param list<VisitanteDoDia> $doDia */
    private function resumo(string $agora, array $doDia): MandarResumoDaRecepcao
    {
        $teste = $this;
        $email = new class ($teste) implements AvisoPorEmail {
            public function __construct(private readonly MandarResumoDaRecepcaoTest $teste)
            {
            }

            public function pedidoDeManutencao(int $numero, string $para): void
            {
            }

            public function pedidoDeVisita(int $visitaId, int $conflitos, string $para): void
            {
            }

            public function pedidoDeAcesso(int $numero, PedidoDeAcesso $pedido, string $para): void
            {
            }

            public function resumoDaRecepcao(DateTimeImmutable $dia, int $visitantes, int $pedidos, string $para): void
            {
                $this->teste->anotar($visitantes, $pedidos, $para);
            }

            public function pedidoAdministrativo(
                int $numero,
                TipoAdministrativo $tipo,
                bool $corrigido,
                string $para
            ): void {
            }

            public function documentoCorrigido(string $formulario, int $numero, string $para): void
            {
            }
        };

        return new MandarResumoDaRecepcao(
            $this->repositorio($doDia),
            $email,
            new EnderecosDosAvisos('', '', '', '', 'recepcao@exemplo.invalid'),
            new RelogioParado($agora)
        );
    }

    public function anotar(int $visitantes, int $pedidos, string $para): void
    {
        $this->mandados[] = [$visitantes, $pedidos, $para];
    }

    private function visitante(?int $pedido): VisitanteDoDia
    {
        $inicio = new DateTimeImmutable('2026-12-10 09:00');

        return new VisitanteDoDia($inicio, 'Pessoa', '', '', $pedido, 'visita', '', '', null);
    }

    /** @param list<VisitanteDoDia> $doDia */
    private function repositorio(array $doDia): RepositorioDeVisitantes
    {
        return new class ($doDia) implements RepositorioDeVisitantes {
            /** @param list<VisitanteDoDia> $doDia */
            public function __construct(private readonly array $doDia)
            {
            }

            public function substituir(int $visitaId, array $visitantes, DateTimeImmutable $quando): void
            {
            }

            public function daVisita(int $visitaId): array
            {
                return [];
            }

            public function gravarCodigo(int $visitaId, string $resumo): void
            {
            }

            public function codigo(int $visitaId): ?CodigoGuardado
            {
                return null;
            }

            public function registrarTentativa(int $visitaId, int $tentativas, ?DateTimeImmutable $bloqueadoAte): void
            {
            }

            public function fimDoPedidoDaConta(int $visitaId, int $contaId): ?DateTimeImmutable
            {
                return null;
            }

            public function doDia(DateTimeImmutable $dia, string $busca): array
            {
                return $this->doDia;
            }

            public function gravarAvulso(VisitanteAvulso $visitante, CpfGuardado $cpf, DateTimeImmutable $quando): void
            {
            }

            public function apagarDadosVencidos(DateTimeImmutable $limite, DateTimeImmutable $quando): int
            {
                return 0;
            }
        };
    }
}
