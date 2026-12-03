<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Field;

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\Component\Content\Site\Helper\RouteHelper;

\defined('_JEXEC') or die;

/**
 * Tela 25: na edição da Conecta News, a lista só de leitura das notícias marcadas com ela e o botão
 * "Copiar link da edição" (RF-31). Não grava valor.
 */
final class NoticiasdaedicaoField extends FormField
{
    /** @var string */
    protected $type = 'Noticiasdaedicao';

    protected function getInput(): string
    {
        Factory::getApplication()->getLanguage()->load('com_centro', JPATH_ADMINISTRATOR . '/components/com_centro');
        $id = (int) $this->form->getValue('id');
        if ($id === 0) {
            return '<p>' . Text::_('COM_CENTRO_EDICAO_SALVE_ANTES') . '</p>';
        }
        $noticias = CentroComponent::instancia()->edicoes()->noticias($id, false);
        $link = htmlspecialchars($this->linkDaEdicao($id));

        return '<p>' . Text::sprintf('COM_CENTRO_EDICAO_NOTICIAS', count($noticias)) . '</p>'
            . $this->tabela($noticias)
            . '<p class="small">' . Text::_('COM_CENTRO_EDICAO_SO_LEITURA') . '</p>'
            . '<button type="button" class="btn btn-secondary" data-link="' . $link . '"'
            . ' onclick="navigator.clipboard.writeText(this.dataset.link)">'
            . Text::_('COM_CENTRO_EDICAO_COPIAR_LINK') . '</button> <code>' . $link . '</code>';
    }

    /** @param list<object> $noticias */
    private function tabela(array $noticias): string
    {
        $celula = static fn (string $texto): string => '<td>' . htmlspecialchars($texto) . '</td>';
        $linhas = array_map(
            static fn (object $noticia): string => '<tr>' . $celula((string) $noticia->title)
                . $celula((string) $noticia->category_title) . $celula(Text::_((string) $noticia->estagio)) . '</tr>',
            $noticias
        );
        $cabecalho = array_map(
            static fn (string $chave): string => '<th scope="col">' . Text::_($chave) . '</th>',
            ['JGLOBAL_TITLE', 'COM_CENTRO_EDICAO_CATEGORIA', 'JSTAGE']
        );

        return '<table class="table"><thead><tr>' . implode('', $cabecalho) . '</tr></thead>'
            . '<tbody>' . implode('', $linhas) . '</tbody></table>';
    }

    /** Endereço da edição no site, para a administração colar no e-mail do Outlook (6.3). */
    private function linkDaEdicao(int $id): string
    {
        $rota = RouteHelper::getArticleRoute(
            $id,
            (int) $this->form->getValue('catid')
        );

        return Route::link('site', $rota, false, Route::TLS_IGNORE, true);
    }
}
