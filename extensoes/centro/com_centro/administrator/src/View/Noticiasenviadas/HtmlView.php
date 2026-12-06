<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Noticiasenviadas;

use Firjan\Component\Centro\Administrator\Helper\NavegacaoDaFicha;
use Firjan\Component\Centro\Administrator\Model\NoticiasenviadasModel;
use Firjan\Component\Centro\Administrator\Helper\OpcoesDaTela;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

/** Tela 31: notícias enviadas pelo site (RN-30). */
final class HtmlView extends BaseHtmlView
{
    /** @var list<object> */
    public array $itens = [];

    public string $situacao = '';

    /** RN-53: o filtro "Sobre o quê?"; vazio é todos. */
    public string $sobre = '';

    public function display($tpl = null): void
    {
        $modelo = $this->getModel();
        if (!$modelo instanceof NoticiasenviadasModel) {
            throw new \RuntimeException('Modelo das notícias enviadas ausente.');
        }
        $this->situacao = $modelo->situacao();
        $this->sobre = $modelo->sobre();
        $itens = $modelo->getItems();
        $this->itens = is_array($itens) ? array_values($itens) : [];
        NavegacaoDaFicha::guardar('noticiasenviadas', $this->itens);
        ToolbarHelper::title(Text::_('COM_CENTRO_NOTICIAS_ENVIADAS'));
        OpcoesDaTela::botao();
        parent::display($tpl);
    }
}
