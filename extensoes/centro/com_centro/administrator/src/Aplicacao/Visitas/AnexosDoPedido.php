<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

/** Porta do depósito dos documentos do evento (RN-49): fora da pasta pública, aberto só pelo painel. */
interface AnexosDoPedido
{
    public function guardar(int $visitaId, DocumentoDoEnvio $documento): DocumentoGuardado;

    public function abrir(int $documentoId): ?DocumentoGuardado;
}
