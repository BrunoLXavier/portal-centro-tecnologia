<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Modelos;

use Firjan\Component\Centro\Administrator\Dominio\Modelos\ModeloDeDocumento;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\Preenchimento;
use Throwable;

/** Preenche o Word do modelo e o converte em PDF (RN-154, RN-156); também o "Testar" do painel (RF-74). */
final class GerarDocumento
{
    public function __construct(
        private readonly PreenchedorDeModelo $preenchedor,
        private readonly ConversorDePdf $conversor,
        private readonly ArquivosDosModelos $arquivos,
    ) {
    }

    /**
     * @return string os bytes do PDF
     *
     * @throws ConversaoFalhou
     */
    public function pdf(ModeloDeDocumento $modelo, Preenchimento $preenchimento): string
    {
        $word = $this->arquivos->caminho($modelo->arquivo);
        if ($word === null) {
            throw new ConversaoFalhou('O Word do modelo não está na guarda.');
        }
        $preenchido = null;
        try {
            $preenchido = $this->preenchedor->preencher($word, $preenchimento->paraODocumento());

            return $this->conversor->converter($preenchido);
        } catch (ConversaoFalhou $falha) {
            throw $falha;
        } catch (Throwable $falha) {
            // Word corrompido ou conversor fora do contrato: para quem gera, é a mesma falha (RN-156).
            throw new ConversaoFalhou($falha->getMessage(), 0, $falha);
        } finally {
            if ($preenchido !== null && is_file($preenchido)) {
                unlink($preenchido);
            }
        }
    }

    /** RF-74: um PDF com o valor de exemplo de cada tipo, sem guardar nada. */
    public function exemplo(ModeloDeDocumento $modelo): string
    {
        $valores = [];
        foreach ($modelo->marcadores as $marcador) {
            $valores[$marcador->chave] = $marcador->tipo->exemplo();
        }

        return $this->pdf($modelo, new Preenchimento($modelo, $valores));
    }
}
