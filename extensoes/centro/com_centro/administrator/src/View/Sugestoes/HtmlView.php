<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Sugestoes;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Sugestao;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

/** Tela 21: sugestões pendentes de "Não está na lista" (RN-04). */
final class HtmlView extends BaseHtmlView
{
    /** @var list<Sugestao> */
    public array $sugestoes = [];

    /** @var array<string, list<Opcao>> opções ativas de cada lista que tem sugestão, para "Associar a…" */
    public array $opcoes = [];

    public function display($tpl = null): void
    {
        $repositorio = CentroComponent::instancia()->repositorioDeOpcoes();
        $this->sugestoes = $repositorio->sugestoesPendentes();
        foreach ($this->sugestoes as $sugestao) {
            $this->opcoes[$sugestao->lista->value] ??= $repositorio->ativas($sugestao->lista);
        }
        ToolbarHelper::title(Text::_('COM_CENTRO_SUGESTOES'));
        ToolbarHelper::back('JTOOLBAR_BACK', 'index.php?option=com_centro&view=opcoes');
        parent::display($tpl);
    }
}
