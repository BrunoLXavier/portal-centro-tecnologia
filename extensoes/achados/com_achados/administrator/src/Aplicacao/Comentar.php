<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Aplicacao;

use Blx\Component\Achados\Administrator\Aplicacao\Portas\Auditoria;
use Blx\Component\Achados\Administrator\Aplicacao\Portas\RepositorioDeAchados;
use Blx\Component\Achados\Administrator\Dominio\RegistroInvalido;
use DateTimeImmutable;

/** Conversa do chamado: autor ou administração, a qualquer momento, sem mudar o estado (RN-ACH-09). */
final class Comentar
{
    public function __construct(
        private readonly RepositorioDeAchados $repositorio,
        private readonly Auditoria $auditoria
    ) {
    }

    public function executar(int $achadoId, int $autorId, string $texto, DateTimeImmutable $quando): void
    {
        $achado = $this->repositorio->buscar($achadoId) ?? throw new RegistroInvalido('nao_encontrado');
        $this->repositorio->acrescentarComentario($achadoId, $achado->comentar($autorId, $texto, $quando));
        $this->auditoria->registrar('comentario', $achadoId, $autorId);
    }
}
