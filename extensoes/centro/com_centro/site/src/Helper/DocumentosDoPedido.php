<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\DocumentoGuardado;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/**
 * RN-158, tela 4 do mockup: os documentos gerados no site de um pedido, nas páginas "Minhas …". Cada campo mostra a
 * última versão, com Ver e, com o pedido aberto, o modelo publicado e o conversor no ar, "Corrigir".
 */
final class DocumentosDoPedido
{
    public static function bloco(string $formulario, int $pedidoId): string
    {
        $modelos = CentroComponent::instancia()->modelos();
        $ultimos = [];
        foreach ($modelos->gerados()->doPedido($formulario, $pedidoId) as $documento) {
            $ultimos[$documento->campo] = $documento;
        }
        if ($ultimos === []) {
            return '';
        }
        $linhas = '';
        $fora = false;
        foreach ($ultimos as $documento) {
            [$linha, $semConversor] = self::linha($documento);
            $linhas .= $linha;
            $fora = $fora || $semConversor;
        }

        return '<div class="centro-documentos mt-2"><div class="fw-medium small">'
            . Text::_('COM_CENTRO_SITE_MODELO_DOCUMENTOS') . '</div>' . $linhas
            . ($fora ? '<p class="centro-modelo__fora">' . Text::_('COM_CENTRO_SITE_MODELO_FORA_DO_AR') . '</p>' : '')
            . '</div>';
    }

    /** @return array{0: string, 1: bool} o HTML e se o "Corrigir" sumiu por o conversor estar fora do ar */
    private static function linha(DocumentoGuardado $documento): array
    {
        $modelos = CentroComponent::instancia()->modelos();
        $modelo = $modelos->repositorio()->modelo($documento->modeloId);
        $conta = SessaoDosModelos::conta();
        $podeCorrigir = $modelo !== null && $modelo->publicado && $conta !== null
            && $modelos->corrigir()->doDono($documento->id, $conta) !== null;
        $noAr = $podeCorrigir && ModeloDoCampo::conversorNoAr();
        $nome = htmlspecialchars($modelo->nome ?? Text::_('COM_CENTRO_SITE_MODELO_DOCUMENTO'), ENT_QUOTES, 'UTF-8');
        $ver = Uri::base() . 'index.php?option=com_centro&task=modelo.ver&id=' . $documento->id;
        $detalhe = Text::sprintf(
            'COM_CENTRO_SITE_MODELO_GERADO_EM',
            HTMLHelper::_('date', $documento->criadoEm->format('Y-m-d H:i:s'), 'd/m'),
            $documento->versao
        );
        if ($noAr) {
            ModeloDoCampo::ligarScript();
        }
        $abrir = $noAr ? ' class="centro-modelo centro-modelo--pedido" data-documento="'
            . $documento->id . '"' . ModeloDoCampo::atributos($modelo) : ' class="centro-modelo centro-modelo--pedido"';

        return ['<div' . $abrir . '><div class="centro-gerado centro-gerado--pedido">'
            . '<span class="centro-gerado__pdf">PDF</span><div class="centro-gerado__nome">' . $nome . '.pdf<small>'
            . $detalhe . '</small></div><a href="' . $ver . '" target="_blank" rel="noopener">'
            . Text::_('COM_CENTRO_MODELO_JS_VER') . '</a>'
            . ($noAr ? '<button type="button" class="btn btn-outline-primary btn-sm" data-modelo-corrigir>'
                . Text::_('COM_CENTRO_SITE_MODELO_CORRIGIR') . '</button>' : '')
            . '</div><div class="centro-modelo__gerado" aria-live="polite"></div></div>', $podeCorrigir && !$noAr];
    }
}
