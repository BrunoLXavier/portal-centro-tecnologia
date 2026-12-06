<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos;

use Firjan\Component\Centro\Administrator\Dominio\Acesso\RegraDoDeAcordo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\BlocoDoCatalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Catalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Limites;

/**
 * Pedir acesso ao Parque (RN-85 a RN-92), na ordem de site/tmpl/acesso/default.php e default_acessos.php. Quem
 * recebe só é pedido sem "Para mim", e o treinamento e o de acordo só com área que pede biossegurança (lista
 * editável): o caso de uso fecha esses campos pela regra.
 */
final class PedirAcesso
{
    public const CHAVE = 'acesso';
    private const TRAVA = 'COM_CENTRO_FORMULARIOS_TRAVA_ACESSO';

    public static function catalogo(): Catalogo
    {
        return new Catalogo(self::CHAVE, 'COM_CENTRO_SITE_ACESSO_TITULO', [
            BlocosDoPedido::solicitante(),
            self::quemRecebe(),
            self::acessos(),
            self::biosseguranca(),
        ], 'index.php?option=com_centro&view=acesso', [
            ...Textos::daPagina(
                ['COM_CENTRO_SITE_ACESSO_TITULO', 'COM_CENTRO_SITE_ACESSO_PARA_QUE', 'COM_CENTRO_CARTAO_ACESSO'],
                ['COM_CENTRO_SITE_MANUTENCAO_ENVIADO_TITULO', 'COM_CENTRO_SITE_ACESSO_AVISADA']
            ),
            ...Textos::doEmail(
                'pedido_novo',
                ['COM_CENTRO_SITE_AVISO_ACESSO_ASSUNTO', ['numero', 'quem_recebe', 'area']],
                ['COM_CENTRO_SITE_AVISO_ACESSO_TEXTO', ['numero', 'link', 'quem_recebe', 'area']]
            ),
            ...Textos::doEmail(
                'documento_corrigido',
                ['COM_CENTRO_SITE_AVISO_ACESSO_CORRIGIDO_DOC_ASSUNTO', ['numero']],
                ['COM_CENTRO_SITE_AVISO_ACESSO_CORRIGIDO_DOC_TEXTO', ['numero', 'link']]
            ),
        ]);
    }

    private static function quemRecebe(): BlocoDoCatalogo
    {
        return new BlocoDoCatalogo('quem_recebe', 'COM_CENTRO_SITE_ACESSO_QUEM_RECEBE', [
            Campos::marcar('para_mim', 'COM_CENTRO_SITE_ACESSO_PARA_MIM', false)
                ->comAjuda('COM_CENTRO_SITE_ACESSO_PARA_MIM_DICA'),
            Campos::texto('recebe_nome', 'COM_CENTRO_SITE_ACESSO_RECEBE_NOME', 150, true)->comTrava(self::TRAVA),
            Campos::texto('recebe_telefone', 'COM_CENTRO_SITE_ACESSO_RECEBE_TELEFONE', 30, true),
            Campos::texto('cpf', 'COM_CENTRO_SITE_ACESSO_CPF', 14)->comAjuda('COM_CENTRO_SITE_ACESSO_CPF_DICA')
                ->comTrava(self::TRAVA),
            Campos::texto('cracha', 'COM_CENTRO_SITE_ACESSO_CRACHA', 30, true)
                ->comAjuda('COM_CENTRO_SITE_ACESSO_CRACHA_DICA'),
        ]);
    }

    private static function acessos(): BlocoDoCatalogo
    {
        return new BlocoDoCatalogo('acessos', 'COM_CENTRO_SITE_ACESSO_ACESSOS', [
            Campos::escolha('contratacao_id', 'COM_CENTRO_SITE_ACESSO_CONTRATACAO', true),
            Campos::escolha('hub', 'COM_CENTRO_SITE_ACESSO_HUB', true),
            Campos::escolha('comuns', 'COM_CENTRO_SITE_ACESSO_COMUNS', true),
            Campos::escolha('area_restrita_id', 'COM_CENTRO_SITE_ACESSO_AREA_RESTRITA', true),
        ]);
    }

    private static function biosseguranca(): BlocoDoCatalogo
    {
        $deAcordo = new Limites(
            arquivos: RegraDoDeAcordo::MAXIMO_DE_ARQUIVOS,
            megabytes: intdiv(RegraDoDeAcordo::MAXIMO_DE_BYTES, 1024 * 1024)
        );

        return new BlocoDoCatalogo('biosseguranca', 'COM_CENTRO_SITE_ACESSO_BIOSSEGURANCA', [
            Campos::data('treinamento', 'COM_CENTRO_SITE_ACESSO_TREINAMENTO'),
            Campos::anexo('de_acordo', 'COM_CENTRO_SITE_ACESSO_DE_ACORDO', $deAcordo, true)
                ->comAjuda('COM_CENTRO_SITE_ACESSO_DE_ACORDO_DICA'),
        ]);
    }
}
