<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Administrativo;

/** Um anexo do pedido administrativo já guardado fora da pasta pública (RN-109); "arquivo" é relativo ao depósito. */
final readonly class AnexoGuardado
{
    public function __construct(
        public int $id,
        public int $administrativoId,
        public string $campo,
        public int $rodada,
        public string $nomeOriginal,
        public string $arquivo,
        public string $tipo,
        public int $bytes,
    ) {
    }
}
