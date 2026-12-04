<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use DateTimeImmutable;

/** Onde o limite de envios guarda quando cada navegador enviou; a chave nunca é o IP puro (RN-23). */
interface RegistroDeEnvios
{
    /** Quantos envios da chave existem a partir do instante. */
    public function contar(string $chave, DateTimeImmutable $desde): int;

    public function registrar(string $chave, DateTimeImmutable $quando): void;

    /** Apaga todos os envios, de qualquer chave, mais velhos que o instante. */
    public function apagarAntesDe(DateTimeImmutable $instante): void;
}
