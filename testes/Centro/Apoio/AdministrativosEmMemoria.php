<?php

declare(strict_types=1);

namespace Testes\Centro\Apoio;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\AdministrativoResumido;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\PedidoGuardado;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\RepositorioDeAdministrativos;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\MudancaDeEstadoDoAdministrativo;

/** Repositório falso do pedido administrativo: anota o limite do prazo de exclusão (RN-111). */
final class AdministrativosEmMemoria implements RepositorioDeAdministrativos
{
    private ?DateTimeImmutable $limite = null;

    public function limite(): ?DateTimeImmutable
    {
        return $this->limite;
    }

    public function registrar(PedidoGuardado $pedido, ?int $contaId, DateTimeImmutable $quando): int
    {
        return 1;
    }

    public function mudarEstado(int $numero, MudancaDeEstadoDoAdministrativo $mudanca, DateTimeImmutable $quando): void
    {
    }

    public function daConta(int $contaId): array
    {
        return [];
    }

    public function respostasDe(int $numero): array
    {
        return [];
    }

    public function daContaPorNumero(int $numero, int $contaId): ?AdministrativoResumido
    {
        return null;
    }

    public function registrarCorrecao(int $numero, string $comentario, DateTimeImmutable $quando): int
    {
        return 1;
    }

    public function apagarSensiveis(DateTimeImmutable $limite, DateTimeImmutable $quando): int
    {
        $this->limite = $limite;

        return 1;
    }
}
