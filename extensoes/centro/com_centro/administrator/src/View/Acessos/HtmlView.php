<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Acessos;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Helper\NavegacaoDaFicha;
use Firjan\Component\Centro\Administrator\Model\AcessosModel;
use Firjan\Component\Centro\Administrator\Helper\OpcoesDaTela;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

/** RF-55 (tela 9 do mockup da fase 3): os pedidos de acesso, com o CPF só nos dois últimos dígitos. */
final class HtmlView extends BaseHtmlView
{
    /** @var list<object> */
    public array $itens = [];

    /** @var array{estado: string, area: int, contratacao: int, busca: string} */
    public array $filtros;

    /** @var list<Opcao> */
    public array $areas = [];

    /** @var list<Opcao> */
    public array $contratacoes = [];

    public ?Pagination $paginas = null;

    public function display($tpl = null): void
    {
        $modelo = $this->getModel();
        if (!$modelo instanceof AcessosModel) {
            throw new \RuntimeException('Modelo dos pedidos de acesso ausente.');
        }
        $this->filtros = $modelo->filtros();
        $itens = $modelo->getItems();
        $this->itens = is_array($itens) ? array_values($itens) : [];
        NavegacaoDaFicha::guardar('acessos', $this->itens);
        $this->paginas = $modelo->getPagination();
        $opcoes = CentroComponent::instancia()->repositorioDeOpcoes();
        $this->areas = $opcoes->todas(Lista::AreasRestritas);
        $this->contratacoes = $opcoes->todas(Lista::TiposContratacao);
        ToolbarHelper::title(Text::_('COM_CENTRO_ACESSOS'));
        OpcoesDaTela::botao();
        parent::display($tpl);
    }
}
