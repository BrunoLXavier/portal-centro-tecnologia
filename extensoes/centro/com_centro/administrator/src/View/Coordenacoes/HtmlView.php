<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Coordenacoes;

use Firjan\Component\Centro\Administrator\Model\CoordenacoesModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

/** RF-70: a aba Coordenações de "Quem está no prédio", com busca e filtro por unidade. */
final class HtmlView extends BaseHtmlView
{
    /** @var list<object> */
    public array $itens = [];
    /** @var array{busca: string, unidade: int} */
    public array $filtros = ['busca' => '', 'unidade' => 0];
    /** @var list<object> id e nome das unidades, para o filtro */
    public array $unidades = [];
    public bool $podeGerir = false;

    public function display($tpl = null): void
    {
        $itens = $this->get('Items');
        $this->itens = is_array($itens) ? array_values($itens) : [];
        $modelo = $this->getModel();
        if ($modelo instanceof CoordenacoesModel) {
            $this->filtros = $modelo->filtros();
            $this->unidades = $modelo->unidades();
        }
        $this->podeGerir = Factory::getApplication()->getIdentity()?->authorise('centro.listas.gerir', 'com_centro')
            ?? false;
        ToolbarHelper::title(Text::_('COM_CENTRO_COORDENACOES'));
        if ($this->podeGerir) {
            $barra = Toolbar::getInstance();
            $barra->addNew('coordenacao.add', 'COM_CENTRO_NOVA_COORDENACAO');
            $barra->delete('coordenacoes.delete', 'JTOOLBAR_DELETE')->message('COM_CENTRO_CONFIRMA_EXCLUIR_PREDIO')
                ->listCheck(true);
        }

        parent::display($tpl);
    }
}
