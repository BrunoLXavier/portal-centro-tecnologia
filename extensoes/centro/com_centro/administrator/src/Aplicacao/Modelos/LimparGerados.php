<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Modelos;

use DateTimeImmutable;

/**
 * A rotina diária dos documentos gerados: apaga os rascunhos que não foram enviados em 24 horas (RN-156), linha e
 * PDF, e os valores dos pedidos que chegaram ao fim sem passar pela mudança de estado (RN-157).
 */
final class LimparGerados
{
    public const PRAZO_DO_RASCUNHO = '-24 hours';

    public function __construct(
        private readonly RepositorioDeGerados $gerados,
        private readonly ArquivosDosModelos $arquivos,
    ) {
    }

    /** @return array{rascunhos: int, valores: int} quantos rascunhos e quantos pedidos foram limpos */
    public function executar(DateTimeImmutable $agora): array
    {
        $rascunhos = $this->gerados->rascunhosAntesDe($agora->modify(self::PRAZO_DO_RASCUNHO));
        foreach ($rascunhos as $rascunho) {
            $this->arquivos->apagar($rascunho->arquivo);
            $this->gerados->apagar($rascunho->id);
        }

        return ['rascunhos' => count($rascunhos), 'valores' => $this->gerados->apagarValoresDosPedidosNoFim()];
    }
}
