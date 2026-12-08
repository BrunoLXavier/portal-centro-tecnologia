<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos;

use Firjan\Component\Centro\Administrator\Dominio\Formularios\BlocoDoCatalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Catalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Limites;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\RegraDosDocumentos;

/** Pedir evento (RN-27), na ordem do leiaute site/tmpl/evento/default.php; documentos pela RN-49. */
final class PedirEvento
{
    public const CHAVE = 'evento';

    public static function catalogo(): Catalogo
    {
        return new Catalogo(self::CHAVE, 'COM_CENTRO_EVENTO_TITULO', [
            BlocosDoPedido::solicitante(),
            BlocosDoPedido::quando(),
            self::oEvento(),
            BlocosDoPedido::previstos(),
            BlocosDoPedido::visitantes(),
            BlocosDoPedido::espaco(),
            BlocosDoPedido::apoio(),
            BlocosDoPedido::ciencia(),
        ], 'index.php?option=com_centro&view=evento', [
            ...Textos::daPagina(
                ['COM_CENTRO_EVENTO_TITULO', null, 'COM_CENTRO_CARTAO_EVENTO'],
                ['COM_CENTRO_ENVIADO_TITULO', 'COM_CENTRO_EVENTO_ENVIADO_RESPOSTA', ['email']]
            ),
            ...Textos::faixasDoPrazo('COM_CENTRO_EVENTO_PRAZO'),
            ...Textos::doEmail(
                'documento_corrigido',
                ['COM_CENTRO_SITE_AVISO_EVENTO_CORRIGIDO_DOC_ASSUNTO', ['numero']],
                ['COM_CENTRO_SITE_AVISO_EVENTO_CORRIGIDO_DOC_TEXTO', ['numero', 'link']]
            ),
        ]);
    }

    private static function oEvento(): BlocoDoCatalogo
    {
        $documentos = new Limites(
            arquivos: RegraDosDocumentos::MAXIMO_DE_ARQUIVOS,
            megabytes: intdiv(RegraDosDocumentos::MAXIMO_DE_BYTES, 1024 * 1024)
        );

        return new BlocoDoCatalogo('o_evento', 'COM_CENTRO_EVENTO_O_EVENTO', [
            Campos::texto('evento_nome', 'COM_CENTRO_EVENTO_NOME', 255, true)
                ->comTrava('COM_CENTRO_FORMULARIOS_TRAVA_EVENTO'),
            Campos::textoLongo('evento_descricao', 'COM_CENTRO_EVENTO_DESCRICAO', true)
                ->comAjuda('COM_CENTRO_EVENTO_DESCRICAO_DICA'),
            Campos::textoLongo('evento_cronograma', 'COM_CENTRO_EVENTO_CRONOGRAMA', true)
                ->comAjuda('COM_CENTRO_EVENTO_CRONOGRAMA_DICA'),
            Campos::escolha('publicos', 'COM_CENTRO_EVENTO_PUBLICO', true),
            Campos::escolha('necessidades', 'COM_CENTRO_EVENTO_NECESSIDADES'),
            Campos::anexo('documentos', 'COM_CENTRO_EVENTO_DOCUMENTOS', $documentos)
                ->comAjuda('COM_CENTRO_EVENTO_DOCUMENTOS_DICA'),
            ...BlocosDoPedido::projetoEIniciativa(),
        ]);
    }
}
