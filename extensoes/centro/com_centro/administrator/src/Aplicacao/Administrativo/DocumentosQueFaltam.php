<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Administrativo;

use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\PedidoAdministrativo as Catalogo;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\ConsultarConfiguracao;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\DocumentosDoAnexo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Leitura;

/**
 * RN-147: no "Enviar o que falta", os documentos obrigatórios que o pedido pede e ainda não têm arquivo. O caminho
 * relê as respostas guardadas com a configuração de hoje; os arquivos já enviados, na correção inclusive, não contam
 * por documento, porque a correção junta tudo num campo.
 */
final class DocumentosQueFaltam
{
    public function __construct(
        private readonly GuardaDoAdministrativo $guarda,
        private readonly ?ConsultarConfiguracao $configuracao = null,
    ) {
    }

    /** @return list<string> os campos de anexo obrigatórios sem arquivo, na ordem do caminho */
    public function executar(AdministrativoResumido $pedido): array
    {
        $caminho = $this->guarda->caminhos->caminho($pedido->tipo);
        if ($caminho === null) {
            return [];
        }
        $configuracao = $this->configuracao === null ? null : ($this->configuracao)(Catalogo::CHAVE);
        $leitura = new Leitura($this->guarda->repositorio->respostasDe($pedido->numero), [], $configuracao);
        $leitura->noBloco($pedido->tipo->value);
        $caminho->ler($leitura);
        $comArquivo = [];
        foreach ($this->guarda->arquivos->doPedido($pedido->numero) as $anexo) {
            $comArquivo[$anexo->campo] = true;
        }
        // Os pedidos de antes da 1.24.0 guardam os documentos de um grupo juntos, na chave do campo antigo.
        foreach (DocumentosDoAnexo::GRUPOS as $grupo => $documentos) {
            if (isset($comArquivo[$grupo])) {
                $comArquivo += array_fill_keys($documentos, true);
            }
        }
        $faltam = [];
        foreach ($leitura->respostas()->anexos as $campo) {
            if ($campo->obrigatorio && !isset($comArquivo[$campo->nome])) {
                $faltam[] = $campo->nome;
            }
        }

        return $faltam;
    }
}
