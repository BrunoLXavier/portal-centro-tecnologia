<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Administrativos;

use Firjan\Component\Centro\Administrator\Helper\NavegacaoDaFicha;
use Firjan\Component\Centro\Administrator\Model\AdministrativosModel;
use Firjan\Component\Centro\Administrator\Helper\OpcoesDaTela;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

/** RF-60 (tela 9 do mockup da fase 5): os pedidos administrativos, com os novos e os corrigidos em destaque. */
final class HtmlView extends BaseHtmlView
{
    /** @var list<object> */
    public array $itens = [];

    /** @var array{estado: string, tipo: string, coordenacao: string, busca: string} */
    public array $filtros;

    /** @var list<string> */
    public array $coordenacoes = [];

    public ?Pagination $paginas = null;

    public function display($tpl = null): void
    {
        $modelo = $this->getModel();
        if (!$modelo instanceof AdministrativosModel) {
            throw new \RuntimeException('Modelo dos pedidos administrativos ausente.');
        }
        $this->filtros = $modelo->filtros();
        $itens = $modelo->getItems();
        $this->itens = is_array($itens) ? array_values($itens) : [];
        NavegacaoDaFicha::guardar('administrativos', $this->itens);
        $this->paginas = $modelo->getPagination();
        $this->coordenacoes = $modelo->coordenacoes();
        ToolbarHelper::title(Text::_('COM_CENTRO_ADMINISTRATIVOS'));
        OpcoesDaTela::botao();
        parent::display($tpl);
    }
}
