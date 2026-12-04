<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Noticiaenviada;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Model\NoticiaenviadaModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

/** Tela 31: uma notícia enviada, com "Transformar em notícia" e "Descartar" (RN-30). */
final class HtmlView extends BaseHtmlView
{
    public object $item;

    /** @var list<Opcao> motivos de não publicação, para o descarte */
    public array $motivos = [];

    public bool $podeTratar = false;

    public function display($tpl = null): void
    {
        $modelo = $this->getModel();
        if (!$modelo instanceof NoticiaenviadaModel) {
            throw new \RuntimeException('Modelo da notícia enviada ausente.');
        }
        $item = $modelo->item(Factory::getApplication()->getInput()->getInt('id'));
        if ($item === null) {
            throw new \RuntimeException(Text::_('COM_CENTRO_NOTICIA_NAO_ENCONTRADA'), 404);
        }
        $this->item = $item;
        $this->motivos = CentroComponent::instancia()->repositorioDeOpcoes()->ativas(Lista::MotivosNaoPublicacao);
        $this->podeTratar = Factory::getApplication()->getIdentity()?->authorise('core.create', 'com_content')
            ?? false;
        ToolbarHelper::title($this->escape((string) $item->titulo));
        ToolbarHelper::back('JTOOLBAR_BACK', 'index.php?option=com_centro&view=noticiasenviadas');
        parent::display($tpl);
    }
}
