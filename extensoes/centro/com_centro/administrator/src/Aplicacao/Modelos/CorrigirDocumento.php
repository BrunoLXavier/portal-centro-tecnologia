<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Modelos;

use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\AvisarDocumentoCorrigido;
use Firjan\Component\Centro\Administrator\Aplicacao\Cifra\Cifra;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\FimDoPedido;

/**
 * RN-158: "Corrigir" um documento gerado no site, só pela conta dona e com o pedido aberto. O PDF novo entra no
 * pedido como versão nova, sem apagar a anterior, e a equipe é avisada; se o modelo passou a pedir assinatura, só
 * gera o PDF para baixar e assinar.
 */
final class CorrigirDocumento
{
    public function __construct(
        private readonly RepositorioDeModelos $modelos,
        private readonly RepositorioDeGerados $gerados,
        private readonly GerarRascunho $gerar,
        private readonly ArquivosDosModelos $arquivos,
        private readonly AnexosDosPedidos $anexos,
        private readonly AvisarDocumentoCorrigido $aviso,
        private readonly Cifra $cifra,
    ) {
    }

    /** O documento do pedido aberto da conta; null quando não é dela, não tem pedido ou o pedido acabou. */
    public function doDono(int $id, int $donoId): ?DocumentoGuardado
    {
        $documento = $this->gerados->documento($id);
        if ($documento === null || $documento->pedidoId === null || $documento->donoId !== $donoId) {
            return null;
        }
        $estado = $this->gerados->estadoDoPedido($documento->formulario, $documento->pedidoId);

        return $estado === null || FimDoPedido::chegou($documento->formulario, $estado) ? null : $documento;
    }

    /**
     * Os valores da vez anterior, os sensíveis decifrados, só para a conta dona (ADR 0007).
     *
     * @return array<string, string>|null
     */
    public function valores(int $id, int $donoId): ?array
    {
        $documento = $this->doDono($id, $donoId);
        if ($documento === null) {
            return null;
        }
        $sensiveis = array_map(
            fn (string $guardado): string => $guardado === '' ? '' : (string) $this->cifra->decifrar($guardado),
            $documento->cifrados
        );

        return $sensiveis + $documento->valores;
    }

    /** @param array<string, string> $valores */
    public function executar(int $id, array $valores, QuemGera $quem): DocumentoGerado
    {
        $anterior = $quem->donoId === null ? null : $this->doDono($id, $quem->donoId);
        $modelo = $anterior === null ? null : $this->modelos->modelo($anterior->modeloId);
        // O modelo pode ter mudado de campo depois do envio: a versão nova iria para o campo errado.
        $mesmoCampo = $modelo !== null
            && $modelo->formulario === $anterior->formulario && $modelo->campo === $anterior->campo;
        if ($anterior === null || $anterior->pedidoId === null || $modelo === null || !$mesmoCampo) {
            return new DocumentoGerado(falhou: true);
        }
        $novo = $this->gerar->executar($modelo->id, $valores, $quem);
        if (!$novo->gerado() || $modelo->pedeAssinatura) {
            return $novo;
        }
        $versao = $this->proximaVersao($anterior);
        $this->gerados->anexar($novo->id, $anterior->pedidoId, $quem->donoId, $versao);
        $guardado = $this->gerados->documento($novo->id);
        $pdf = $guardado === null ? null
            : $this->arquivos->paraOEnvio($guardado->arquivo, $modelo->nome . ', versão ' . $versao . '.pdf');
        if ($pdf !== null) {
            $this->anexos->anexar($anterior->formulario, $anterior->pedidoId, $anterior->campo, $pdf);
        }
        $this->aviso->avisar($anterior->formulario, $anterior->pedidoId, explode('.', $anterior->campo)[0]);

        return $novo;
    }

    private function proximaVersao(DocumentoGuardado $anterior): int
    {
        $versoes = [0];
        foreach ($this->gerados->doPedido($anterior->formulario, (int) $anterior->pedidoId) as $documento) {
            if ($documento->campo === $anterior->campo) {
                $versoes[] = $documento->versao;
            }
        }

        return max($versoes) + 1;
    }
}
