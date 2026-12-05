<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\AnexosDoPedido;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoDoEnvio;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoGuardado;

final class AnexosEmMemoria implements AnexosDoPedido
{
    /** @var list<DocumentoGuardado> */
    public array $guardados = [];

    public function guardar(int $visitaId, DocumentoDoEnvio $documento): DocumentoGuardado
    {
        $guardado = new DocumentoGuardado(
            count($this->guardados) + 1,
            $visitaId,
            $documento->nomeOriginal(),
            "{$visitaId}/" . (count($this->guardados) + 1),
            (string) $documento->tipoReal(),
            $documento->bytes()
        );
        $this->guardados[] = $guardado;

        return $guardado;
    }

    public function abrir(int $documentoId): ?DocumentoGuardado
    {
        return $this->guardados[$documentoId - 1] ?? null;
    }

    public function daVisita(int $visitaId): array
    {
        return array_values(array_filter(
            $this->guardados,
            static fn (DocumentoGuardado $documento): bool => $documento->visitaId === $visitaId
        ));
    }

    public function caminho(DocumentoGuardado $documento): string
    {
        return "/deposito/{$documento->arquivo}";
    }
}
