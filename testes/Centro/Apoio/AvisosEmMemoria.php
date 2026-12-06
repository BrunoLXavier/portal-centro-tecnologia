<?php

declare(strict_types=1);

namespace Testes\Centro\Apoio;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\PedidoDeAcesso;
use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\AvisoPorEmail;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;

/** Guarda os avisos de pedido de visita em vez de mandar e-mail; os outros avisos não são usados nos testes. */
final class AvisosEmMemoria implements AvisoPorEmail
{
    /** @var list<array{visita: int, conflitos: int, para: string}> */
    public array $visitas = [];

    /** @var list<string> formulário, número e endereço de cada documento corrigido (RN-158) */
    public array $corrigidos = [];

    public function pedidoDeManutencao(int $numero, string $para): void
    {
    }

    public function pedidoDeVisita(int $visitaId, int $conflitos, string $para): void
    {
        $this->visitas[] = ['visita' => $visitaId, 'conflitos' => $conflitos, 'para' => $para];
    }

    public function pedidoDeAcesso(int $numero, PedidoDeAcesso $pedido, string $para): void
    {
    }

    public function resumoDaRecepcao(DateTimeImmutable $dia, int $visitantes, int $pedidos, string $para): void
    {
    }

    public function pedidoAdministrativo(int $numero, TipoAdministrativo $tipo, bool $corrigido, string $para): void
    {
    }

    public function documentoCorrigido(string $formulario, int $numero, string $para): void
    {
        $this->corrigidos[] = $formulario . ' ' . $numero . ' ' . $para;
    }
}
