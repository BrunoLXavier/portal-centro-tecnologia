<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Opcoes;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Sugestao;
use Firjan\Component\Centro\Administrator\Model\OpcoesModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

/** Tela 11: listas de opções (RF-01). */
final class HtmlView extends BaseHtmlView
{
    public Lista $lista;

    /** @var list<array{opcao: Opcao, usos: int}> */
    public array $linhas = [];

    /** @var list<Sugestao> */
    public array $sugestoes = [];

    public bool $podeGerir = false;

    public function display($tpl = null): void
    {
        $modelo = $this->getModel();
        if (!$modelo instanceof OpcoesModel) {
            throw new \RuntimeException('Modelo de opções ausente.');
        }
        $this->lista = $modelo->lista();
        $this->linhas = $modelo->linhas();
        $this->sugestoes = $modelo->sugestoesDaLista();
        $this->podeGerir = Factory::getApplication()->getIdentity()?->authorise('centro.listas.gerir', 'com_centro')
            ?? false;
        $this->montarBarra();
        parent::display($tpl);
    }

    private function montarBarra(): void
    {
        ToolbarHelper::title(Text::_('COM_CENTRO_OPCOES'));
        if ($this->podeGerir) {
            $barra = Toolbar::getInstance();
            $barra->addNew('opcao.add', 'COM_CENTRO_NOVA_OPCAO');
            $barra->publish('opcoes.publish', 'COM_CENTRO_ATIVAR')->listCheck(true);
            $barra->unpublish('opcoes.unpublish', 'COM_CENTRO_DESATIVAR')->listCheck(true);
            // RN-106: os tipos do administrativo são fixos; só o texto breve muda, numa tela própria.
            $barra->linkButton('tipos-administrativos', 'COM_CENTRO_ADM_TIPOS')
                ->url('index.php?option=com_centro&view=tiposadministrativos')
                ->icon('icon-list');
        }
        if (Factory::getApplication()->getIdentity()?->authorise('core.admin', 'com_centro')) {
            ToolbarHelper::preferences('com_centro');
        }
    }
}
