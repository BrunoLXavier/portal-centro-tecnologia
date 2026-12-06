<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Controller;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoDoEnvio;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Site\Helper\SessaoDosModelos;

\defined('_JEXEC') or die;

/**
 * RN-155, RN-157: os PDFs gerados no site entram no envio como arquivos do campo (jform[gerados][<campo>][]), presos
 * ao pedido depois de gravado. Com erro no envio, voltam ao campo pela sessão, porque não precisam ser escolhidos de
 * novo como os arquivos soltos.
 */
trait ComDocumentosGerados
{
    /**
     * Os gerados aceitos, por campo do modelo ("bloco.campo") e pelo id.
     *
     * @return array<string, array<int, DocumentoDoEnvio>>
     */
    private function documentosGerados(string $formulario): array
    {
        $jform = $this->input->post->get('jform', [], 'array');
        $pedidos = is_array($jform) && is_array($jform['gerados'] ?? null) ? $jform['gerados'] : [];

        return CentroComponent::instancia()->modelos()->anexarGerados()
            ->documentos($formulario, $pedidos, SessaoDosModelos::resumo());
    }

    /**
     * Os arquivos do campo com os gerados dele no fim.
     *
     * @param list<DocumentoDoEnvio> $arquivos
     * @param array<string, array<int, DocumentoDoEnvio>> $gerados
     * @return list<DocumentoDoEnvio>
     */
    private static function comGerados(array $arquivos, array $gerados, string $campo): array
    {
        return [...$arquivos, ...array_values($gerados[$campo] ?? [])];
    }

    /**
     * Prende os gerados ao pedido gravado e esquece os devolvidos de um envio recusado antes, que não voltam mais.
     *
     * @param array<string, array<int, DocumentoDoEnvio>> $gerados
     */
    private function prenderGerados(string $formulario, array $gerados, int $pedidoId, ?int $donoId): void
    {
        SessaoDosModelos::devolver($formulario, []);
        // O robô da armadilha recebe a confirmação sem pedido gravado (RN-23).
        if ($pedidoId <= 0) {
            return;
        }
        CentroComponent::instancia()->modelos()->anexarGerados()->prender($gerados, $pedidoId, $donoId);
    }

    /** @param array<string, array<int, DocumentoDoEnvio>> $gerados */
    private function devolverGerados(string $formulario, array $gerados): void
    {
        $ids = array_map(static fn (array $porId): array => array_keys($porId), $gerados);
        SessaoDosModelos::devolver($formulario, $ids);
    }
}
