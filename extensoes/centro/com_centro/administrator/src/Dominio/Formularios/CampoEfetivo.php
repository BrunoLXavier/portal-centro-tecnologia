<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formularios;

use DateTimeImmutable;

/** Um campo com o catálogo e os ajustes juntos: o que o site desenha e o servidor confere. */
final readonly class CampoEfetivo
{
    public function __construct(
        public CampoDoCatalogo $catalogo,
        public ?string $rotuloDigitado,
        public ?string $ajudaDigitada,
        public bool $aparece,
        public bool $obrigatorio,
        public Limites $limites,
        public ?DateTimeImmutable $desligadoEm,
        public bool $mudado,
    ) {
    }

    public function chave(): string
    {
        return $this->catalogo->chave;
    }
}
