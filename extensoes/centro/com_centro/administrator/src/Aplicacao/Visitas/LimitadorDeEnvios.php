<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * RN-23: limite de pedidos sem login por navegador num intervalo, sem serviço externo. Os registros
 * vencidos saem a cada consulta, para não guardar rastro além do necessário.
 */
final class LimitadorDeEnvios
{
    public function __construct(
        private readonly RegistroDeEnvios $registro,
        private readonly int $limite,
        private readonly int $intervaloEmMinutos,
    ) {
        if ($limite < 1 || $intervaloEmMinutos < 1) {
            throw new InvalidArgumentException('O limite e o intervalo precisam ser positivos.');
        }
    }

    public function permite(string $chave, DateTimeImmutable $agora): bool
    {
        $inicioDaJanela = $agora->modify("-{$this->intervaloEmMinutos} minutes");
        $this->registro->apagarAntesDe($inicioDaJanela);

        return $this->registro->contar($chave, $inicioDaJanela) < $this->limite;
    }

    public function registrar(string $chave, DateTimeImmutable $agora): void
    {
        $this->registro->registrar($chave, $agora);
    }
}
