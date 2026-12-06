<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Manutencao;

use Firjan\Component\Centro\Administrator\Helper\NavegacaoDaFicha;
use Firjan\Component\Centro\Administrator\Model\ManutencaoModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

/** RF-14 e RN-60 (tela 9 do mockup da fase 2): um pedido de manutenção, com a mudança de estado. */
final class HtmlView extends BaseHtmlView
{
    public object $item;

    public function display($tpl = null): void
    {
        $modelo = $this->getModel();
        if (!$modelo instanceof ManutencaoModel) {
            throw new \RuntimeException('Modelo do pedido de manutenção ausente.');
        }
        $numero = Factory::getApplication()->getInput()->getInt('id');
        $item = $modelo->item($numero);
        if ($item === null) {
            throw new \RuntimeException(Text::_('COM_CENTRO_MANUTENCAO_NAO_ENCONTRADO'), 404);
        }
        $modelo->marcarAberto($numero);
        $this->item = $item;
        ToolbarHelper::title(Text::sprintf('COM_CENTRO_MANUTENCAO_NUMERO', $numero));
        NavegacaoDaFicha::barra('manutencoes', 'manutencao', $numero);
        parent::display($tpl);
    }
}
