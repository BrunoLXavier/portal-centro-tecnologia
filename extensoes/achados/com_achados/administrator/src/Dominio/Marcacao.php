<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Dominio;

/** RN-ACH-02: marcação numerada, com tipo e comentário obrigatório; a tarja não tem número nem comentário. */
final class Marcacao
{
    public function __construct(
        public readonly int $numero,
        public readonly TipoMarcacao $tipo,
        public readonly Retangulo $area,
        public readonly string $comentario
    ) {
        if ($tipo->numerada() && trim($comentario) === '') {
            throw new RegistroInvalido('marcacao_sem_comentario');
        }
    }
}
