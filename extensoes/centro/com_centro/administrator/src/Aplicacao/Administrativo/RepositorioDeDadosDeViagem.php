<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Administrativo;

use DateTimeImmutable;

/** Onde ficam os "Dados para viagem" de cada conta (RN-113), já cifrados. */
interface RepositorioDeDadosDeViagem
{
    public function cifradosDaConta(int $contaId): ?string;

    public function gravar(int $contaId, string $cifrados, DateTimeImmutable $quando): void;

    public function apagar(int $contaId): void;
}
