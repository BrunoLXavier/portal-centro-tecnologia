<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Aplicacao\Portas;

/** Registro das ações sobre os chamados, além do histórico. Ponto de extensão (RN-ACH-13). */
interface Auditoria
{
    /** @param array<string, scalar|null> $detalhes */
    public function registrar(string $acao, int $achadoId, int $usuarioId, array $detalhes = []): void;
}
