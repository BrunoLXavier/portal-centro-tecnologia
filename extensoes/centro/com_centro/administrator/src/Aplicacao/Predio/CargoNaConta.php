<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Predio;

use Firjan\Component\Centro\Administrator\Dominio\Predio\CargoDeGestor;

/**
 * O cargo e a coordenação que valem para uma conta (RN-144, RN-145): os da ficha do gestor com o mesmo e-mail ou,
 * sem ficha, o cargo do perfil que não seja de gestor. Gerente só pela ficha.
 */
final readonly class CargoNaConta
{
    public function __construct(
        public ?string $cargo,
        public bool $ehGestor = false,
        public ?int $coordenacaoId = null,
        public string $coordenacao = '',
    ) {
    }

    public function ehGerente(): bool
    {
        return $this->ehGestor && $this->cargo === CargoDeGestor::Gerente->value;
    }
}
