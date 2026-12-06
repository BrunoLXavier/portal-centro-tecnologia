<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Manutencoes;

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Helper\NavegacaoDaFicha;
use Firjan\Component\Centro\Administrator\Model\ManutencoesModel;
use Firjan\Component\Centro\Administrator\Helper\OpcoesDaTela;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

/** RF-14 (tela 8 do mockup da fase 2): a fila de pedidos de manutenção. */
final class HtmlView extends BaseHtmlView
{
    /** @var list<object> */
    public array $itens = [];

    /** @var array{estado: string, tipo: string, prioridade: string, unidade: int, busca: string} */
    public array $filtros;

    /** @var list<\Firjan\Component\Centro\Administrator\Dominio\Predio\Unidade> */
    public array $unidades = [];

    public ?Pagination $paginas = null;

    public function display($tpl = null): void
    {
        $modelo = $this->getModel();
        if (!$modelo instanceof ManutencoesModel) {
            throw new \RuntimeException('Modelo dos pedidos de manutenção ausente.');
        }
        $this->filtros = $modelo->filtros();
        $itens = $modelo->getItems();
        $this->itens = is_array($itens) ? array_values($itens) : [];
        NavegacaoDaFicha::guardar('manutencoes', $this->itens);
        $this->paginas = $modelo->getPagination();
        $this->unidades = CentroComponent::instancia()->unidadesDoPredio();
        ToolbarHelper::title(Text::_('COM_CENTRO_MANUTENCOES'));
        OpcoesDaTela::botao();
        parent::display($tpl);
    }
}
