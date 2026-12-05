<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\RegistroDeEnvios;

final class RegistroDeEnviosEmMemoria implements RegistroDeEnvios
{
    /** @var list<array{string, DateTimeImmutable}> */
    public array $envios = [];

    public function contar(string $chave, DateTimeImmutable $desde): int
    {
        return count(array_filter(
            $this->envios,
            static fn (array $envio): bool => $envio[0] === $chave && $envio[1] >= $desde
        ));
    }

    public function registrar(string $chave, DateTimeImmutable $quando): void
    {
        $this->envios[] = [$chave, $quando];
    }

    public function apagarAntesDe(DateTimeImmutable $instante): void
    {
        $this->envios = array_values(array_filter(
            $this->envios,
            static fn (array $envio): bool => $envio[1] >= $instante
        ));
    }
}
