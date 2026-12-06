<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Modelos;

use DateTimeImmutable;

/** Quem gera o PDF no site e quando: a sessão (resumo), a conta, se entrou, e o instante (RN-156, RN-158). */
final class QuemGera
{
    public function __construct(
        public readonly string $sessao,
        public readonly ?int $donoId,
        public readonly DateTimeImmutable $agora,
    ) {
    }
}
