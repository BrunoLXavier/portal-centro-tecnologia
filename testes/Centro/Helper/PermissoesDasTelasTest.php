<?php

declare(strict_types=1);

namespace Testes\Centro\Helper;

use Firjan\Component\Centro\Administrator\Helper\PermissoesDasTelas;
use Joomla\CMS\User\User;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Cada tela do Centro no painel exige a sua permissão (RF-15), sem diferenciar maiúsculas no nome da tela, porque o
 * Joomla acha a classe da tela por ucfirst(); tela desconhecida é recusada (varredura de segurança, 11/12/2026).
 */
final class PermissoesDasTelasTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        \defined('_JEXEC') || \define('_JEXEC', 1);
        require_once __DIR__ . '/../Apoio/JoomlaMinimo/User.php';
    }

    #[TestDox('RF-15: a lista da recepção com maiúscula exige a mesma permissão que em minúsculas')]
    public function testMaiusculaNaoPulaAPermissao(): void
    {
        $manutencao = self::usuario('centro.manutencao.gerir');

        self::assertFalse(PermissoesDasTelas::podeVer($manutencao, 'visitantesdodia'));
        self::assertFalse(PermissoesDasTelas::podeVer($manutencao, 'Visitantesdodia'));
        self::assertFalse(PermissoesDasTelas::podeVer($manutencao, 'Administrativo'));
        self::assertFalse(PermissoesDasTelas::podeVer($manutencao, 'ACESSO'));
    }

    #[TestDox('RF-15: quem tem a permissão abre a tela com qualquer grafia do nome')]
    public function testQuemTemAPermissaoAbre(): void
    {
        $recepcao = self::usuario('centro.visitantes.ver');

        self::assertTrue(PermissoesDasTelas::podeVer($recepcao, 'Visitantesdodia'));
        self::assertTrue(PermissoesDasTelas::podeVer($recepcao, 'visitanteavulso'));
    }

    #[TestDox('RF-15: tela que o mapa não conhece é recusada, e o Início é livre')]
    public function testTelaDesconhecidaERecusadaEInicioLivre(): void
    {
        $semNada = self::usuario();

        self::assertFalse(PermissoesDasTelas::podeVer($semNada, 'telanova'));
        self::assertTrue(PermissoesDasTelas::podeVer($semNada, 'inicio'));
        self::assertTrue(PermissoesDasTelas::podeVer($semNada, 'Inicio'));
    }

    /** Usuário com só as ações dadas; o construtor do User verdadeiro carregaria a conta do banco. */
    private static function usuario(string ...$acoes): User
    {
        return new class ($acoes) extends User {
            /** @param list<string> $acoes */
            public function __construct(private readonly array $acoes)
            {
            }

            /**
             * @param string $action
             * @param string|null $assetname
             */
            public function authorise($action, $assetname = null): bool
            {
                return in_array($action, $this->acoes, true);
            }
        };
    }
}
