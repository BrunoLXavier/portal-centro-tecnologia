<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Aplicacao;

use Blx\Component\Achados\Administrator\Aplicacao\Portas\Auditoria;
use Blx\Component\Achados\Administrator\Aplicacao\Portas\RepositorioDeAchados;
use Blx\Component\Achados\Administrator\Dominio\EstadoAchado;
use Blx\Component\Achados\Administrator\Dominio\RegistroInvalido;
use DateTimeImmutable;

/** A administração move o chamado para qualquer estado, com comentário opcional (RN-ACH-07, RN-ACH-08). */
final class MudarEstado
{
    public function __construct(
        private readonly RepositorioDeAchados $repositorio,
        private readonly Auditoria $auditoria
    ) {
    }

    public function executar(
        int $achadoId,
        EstadoAchado $destino,
        int $autorId,
        ?string $comentario,
        DateTimeImmutable $quando
    ): void {
        $achado = $this->repositorio->buscar($achadoId) ?? throw new RegistroInvalido('nao_encontrado');
        $mudanca = $achado->mudarEstado($destino, $autorId, $comentario, $quando);
        $this->repositorio->acrescentarMudanca($achadoId, $mudanca);
        $detalhes = ['de' => $mudanca->de?->value, 'para' => $destino->value];
        $this->auditoria->registrar('estado', $achadoId, $autorId, $detalhes);
    }
}
