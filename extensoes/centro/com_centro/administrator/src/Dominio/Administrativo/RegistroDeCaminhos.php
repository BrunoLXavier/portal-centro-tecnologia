<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Administrativo;

/**
 * Os caminhos dos tipos que o site já atende (RN-107). Tipo sem caminho registrado não aparece no pedido: as entregas
 * 5a, 5b e 5c acrescentam caminhos aqui, sem mudar o caso de uso.
 */
final class RegistroDeCaminhos
{
    /** @var array<string, Caminho> */
    private array $caminhos = [];

    public function __construct(Caminho ...$caminhos)
    {
        foreach ($caminhos as $caminho) {
            $this->caminhos[$caminho->tipo()->value] = $caminho;
        }
    }

    public function caminho(TipoAdministrativo $tipo): ?Caminho
    {
        return $this->caminhos[$tipo->value] ?? null;
    }

    /** @return list<TipoAdministrativo> na ordem do Forms */
    public function tipos(): array
    {
        return array_values(array_filter(
            TipoAdministrativo::cases(),
            fn (TipoAdministrativo $tipo): bool => isset($this->caminhos[$tipo->value])
        ));
    }
}
