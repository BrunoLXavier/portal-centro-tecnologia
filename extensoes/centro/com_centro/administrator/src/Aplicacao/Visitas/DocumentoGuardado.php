<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

/** Um documento do evento já guardado fora da pasta pública (RN-49); "arquivo" é o caminho relativo ao depósito. */
final readonly class DocumentoGuardado
{
    public function __construct(
        public int $id,
        public int $visitaId,
        public string $nomeOriginal,
        public string $arquivo,
        public string $tipo,
        public int $bytes,
    ) {
    }
}
