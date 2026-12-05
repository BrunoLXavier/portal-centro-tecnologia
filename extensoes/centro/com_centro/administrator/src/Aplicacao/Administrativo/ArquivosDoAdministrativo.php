<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Administrativo;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoDoEnvio;

/** Os anexos do pedido administrativo (RN-109), fora da pasta pública; só saem pelo painel (RF-60, RF-61). */
interface ArquivosDoAdministrativo
{
    /** @param int $rodada 0 no envio; cada "Enviar o que falta" soma um (RN-110) */
    public function guardar(int $administrativoId, string $campo, int $rodada, DocumentoDoEnvio $documento): void;

    public function abrir(int $anexoId): ?AnexoGuardado;

    /** @return list<AnexoGuardado> na ordem em que chegaram */
    public function doPedido(int $administrativoId): array;

    public function caminho(AnexoGuardado $anexo): string;
}
