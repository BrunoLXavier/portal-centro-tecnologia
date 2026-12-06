<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Modelos;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoDoEnvio;

/**
 * RN-155, RN-157: os PDFs gerados no site que vão no envio como arquivos do campo. Só valem os da própria sessão,
 * ainda sem pedido, do mesmo formulário e campo, de modelo publicado que não pede assinatura (RN-156).
 */
final class AnexarGerados
{
    public function __construct(
        private readonly RepositorioDeModelos $modelos,
        private readonly RepositorioDeGerados $gerados,
        private readonly ArquivosDosModelos $arquivos,
    ) {
    }

    /**
     * @param array<mixed> $pedidos os ids por campo do modelo ("bloco.campo"), como chegam em jform[gerados]
     * @return array<string, array<int, DocumentoDoEnvio>> por campo do modelo, os documentos pelo id do gerado
     */
    public function documentos(string $formulario, array $pedidos, string $sessao): array
    {
        $aceitos = [];
        foreach ($pedidos as $campo => $ids) {
            foreach (is_string($campo) && is_array($ids) ? $ids : [] as $id) {
                $documento = is_numeric($id) ? $this->documento($formulario, $campo, (int) $id, $sessao) : null;
                if ($documento !== null) {
                    $aceitos[$campo][(int) $id] = $documento;
                }
            }
        }

        return $aceitos;
    }

    /**
     * Depois do pedido gravado: os gerados passam a ser do pedido e da conta, se houver.
     *
     * @param array<string, array<int, DocumentoDoEnvio>> $aceitos
     */
    public function prender(array $aceitos, int $pedidoId, ?int $donoId): void
    {
        foreach ($aceitos as $documentos) {
            foreach (array_keys($documentos) as $id) {
                $this->gerados->anexar($id, $pedidoId, $donoId);
            }
        }
    }

    private function documento(string $formulario, string $campo, int $id, string $sessao): ?DocumentoDoEnvio
    {
        $gerado = $this->gerados->documento($id);
        if (
            $gerado === null || $gerado->pedidoId !== null || !hash_equals($gerado->sessao, $sessao)
            || $gerado->formulario !== $formulario || $gerado->campo !== $campo
        ) {
            return null;
        }
        $modelo = $this->modelos->modelo($gerado->modeloId);
        if ($modelo === null || !$modelo->publicado || $modelo->pedeAssinatura) {
            return null;
        }

        return $this->arquivos->paraOEnvio($gerado->arquivo, $modelo->nome . ', versão ' . $gerado->versao . '.pdf');
    }
}
