<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\View\Achados;

use Blx\Component\Achados\Administrator\Extension\AchadosComponent;
use Blx\Component\Achados\Administrator\Model\AchadosModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

/** Tela 16: chamados de todos, com atividade não lida em destaque (RF-ACH-03). */
final class HtmlView extends BaseHtmlView
{
    /** @var array{estado: string, tipo: string, autor: int, periodo: int, busca: string} */
    public array $filtros;

    /** @var list<object> */
    public array $linhas = [];

    /** @var array<int, string> */
    public array $autores = [];

    /** @var list<int> */
    public array $naoLidos = [];

    public function display($tpl = null): void
    {
        $usuario = Factory::getApplication()->getIdentity();
        $modelo = $this->getModel();
        $gestor = $usuario !== null && $usuario->authorise('achados.gerir', 'com_achados');
        if (!$modelo instanceof AchadosModel || !$gestor) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        $this->filtros = $modelo->filtros();
        $this->linhas = $modelo->linhas();
        $this->autores = $modelo->autores();
        $ids = array_map(static fn (object $linha): int => (int) $linha->id, $this->linhas);
        $this->naoLidos = AchadosComponent::instancia()->consulta()->naoLidos($ids, (int) $usuario->id);
        ToolbarHelper::title(Text::_('COM_ACHADOS'));
        if ($usuario->authorise('core.admin', 'com_achados')) {
            ToolbarHelper::preferences('com_achados');
        }
        parent::display($tpl);
    }
}
