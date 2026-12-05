<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos;

use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\AtividadeExterna;
use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\FotosDoEnvio;
use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\NoticiaEnviada;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\BlocoDoCatalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Catalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Limites;

/**
 * Enviar notícia (RN-30, RN-38, RN-53), na ordem de site/tmpl/noticia/default.php e default_sobre.php. Formato e
 * participação só valem no evento; o caso de uso os fecha na visita a outra instituição.
 */
final class EnviarNoticia
{
    public const CHAVE = 'noticia';
    private const TRAVA = 'COM_CENTRO_FORMULARIOS_TRAVA_NOTICIA';
    /** O tamanho das fotos que a FotoDaNoticia aceita hoje, em MB. */
    private const FOTO_MEGABYTES = 5;

    public static function catalogo(): Catalogo
    {
        return new Catalogo(self::CHAVE, 'COM_CENTRO_NOTICIA_TITULO', [
            BlocosDoPedido::solicitante(),
            new BlocoDoCatalogo('a_noticia', 'COM_CENTRO_NOTICIA_A_NOTICIA', [
                Campos::escolha('sobre', 'COM_CENTRO_NOTICIA_SOBRE', true),
                Campos::escolha('visita_id', 'COM_CENTRO_NOTICIA_QUAL_PEDIDO', true)
                    ->dependenteDe('sobre', [NoticiaEnviada::SOBRE_PEDIDO]),
                ...self::atividade(),
                Campos::texto('titulo', 'COM_CENTRO_NOTICIA_CAMPO_TITULO', 200, true)->comTrava(self::TRAVA),
                Campos::textoLongo('texto', 'COM_CENTRO_NOTICIA_CAMPO_TEXTO', true)
                    ->comAjuda('COM_CENTRO_NOTICIA_TEXTO_DICA')->comTrava(self::TRAVA),
                Campos::escolha('categoria_id', 'COM_CENTRO_NOTICIA_CATEGORIA'),
                Campos::anexo('fotos', 'COM_CENTRO_NOTICIA_FOTOS', new Limites(
                    arquivos: FotosDoEnvio::LIMITE,
                    megabytes: self::FOTO_MEGABYTES
                ))->comAjuda('COM_CENTRO_NOTICIA_FOTOS_DICA'),
                Campos::texto('botao_texto', 'COM_CENTRO_NOTICIA_BOTAO_TEXTO', 60),
                Campos::texto('botao_endereco', 'COM_CENTRO_NOTICIA_BOTAO_ENDERECO', 255),
            ]),
        ], 'index.php?option=com_centro&view=noticia', [
            ...Textos::daPagina(
                ['COM_CENTRO_NOTICIA_TITULO', 'COM_CENTRO_NOTICIA_INTRO', 'COM_CENTRO_CARTAO_NOTICIA'],
                ['COM_CENTRO_NOTICIA_ENVIADA_TITULO', 'COM_CENTRO_NOTICIA_ENVIADA_RESPOSTA', ['email']]
            ),
        ]);
    }

    /** @return list<\Firjan\Component\Centro\Administrator\Dominio\Formularios\CampoDoCatalogo> */
    private static function atividade(): array
    {
        $atividade = [NoticiaEnviada::SOBRE_ATIVIDADE];

        return [
            Campos::escolha('atividade_tipo', 'COM_CENTRO_NOTICIA_ATIVIDADE_TIPO', true)
                ->dependenteDe('sobre', $atividade),
            Campos::data('atividade_data', 'COM_CENTRO_NOTICIA_ATIVIDADE_DATA')->dependenteDe('sobre', $atividade),
            Campos::texto('atividade_nome', 'COM_CENTRO_NOTICIA_ATIVIDADE_NOME', 255, true)
                ->dependenteDe('sobre', $atividade),
            Campos::escolha('atividade_formato_id', 'COM_CENTRO_NOTICIA_ATIVIDADE_FORMATO', true)
                ->dependenteDe('atividade_tipo', [AtividadeExterna::EVENTO]),
            Campos::escolha('atividade_participacao_id', 'COM_CENTRO_NOTICIA_ATIVIDADE_PARTICIPACAO', true)
                ->dependenteDe('atividade_tipo', [AtividadeExterna::EVENTO]),
            Campos::numero('atividade_contatos', 'COM_CENTRO_NOTICIA_ATIVIDADE_CONTATOS', new Limites(
                minimo: 0,
                maximo: 100000
            ), true)->dependenteDe('sobre', $atividade),
            Campos::textoLongo('atividade_empresas', 'COM_CENTRO_NOTICIA_ATIVIDADE_EMPRESAS')
                ->dependenteDe('sobre', $atividade),
        ];
    }
}
