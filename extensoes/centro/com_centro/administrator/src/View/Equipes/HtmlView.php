<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Equipes;

use Firjan\Component\Centro\Administrator\Model\EquipesModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;
use RuntimeException;

\defined('_JEXEC') or die;

/** Unidades e equipes (RN-165): a estrutura do prédio numa tela, no lugar de Unidades, Coordenações e Gestores. */
final class HtmlView extends BaseHtmlView
{
    /** @var list<array{unidade: ?object, gestores: list<object>, coordenacoes: list<object>}> */
    public array $arvore = [];

    public bool $podeGerir = false;

    /** @var array{unidade: ?object, gestores: list<object>, coordenacoes: list<object>} o ramo que o leiaute desenha */
    public array $ramo = ['unidade' => null, 'gestores' => [], 'coordenacoes' => []];

    public function display($tpl = null): void
    {
        $modelo = $this->getModel();
        if (!$modelo instanceof EquipesModel) {
            throw new RuntimeException('Modelo de equipes ausente.');
        }
        $this->arvore = $modelo->arvore();
        $this->podeGerir = Factory::getApplication()->getIdentity()?->authorise('centro.listas.gerir', 'com_centro')
            ?? false;
        ToolbarHelper::title(Text::_('COM_CENTRO_EQUIPES'));
        if ($this->podeGerir) {
            $barra = Toolbar::getInstance();
            $barra->addNew('unidade.add', 'COM_CENTRO_NOVO_UNIDADE');
            $barra->publish('unidades.publish', 'JTOOLBAR_PUBLISH')->listCheck(true);
            $barra->unpublish('unidades.unpublish', 'JTOOLBAR_UNPUBLISH')->listCheck(true);
            $barra->delete('equipes.excluir', 'JTOOLBAR_DELETE')->message('COM_CENTRO_CONFIRMA_EXCLUIR_PREDIO')
                ->listCheck(true);
        }
        parent::display($tpl);
    }

    public function tarefa(string $tarefa): string
    {
        return Route::_('index.php?option=com_centro&task=' . $tarefa);
    }

    /** A caixa de marcar de uma linha da árvore, que liga os botões Publicar, Despublicar e Excluir da barra. */
    public function marcar(string $campo, int $id, string $nome): string
    {
        if (!$this->podeGerir) {
            return '';
        }

        return '<input type="checkbox" class="form-check-input" name="' . $campo . '[]" value="' . $id . '"'
            . ' onclick="Joomla.isChecked(this.checked);" aria-label="'
            . $this->escape(Text::sprintf('COM_CENTRO_EQUIPES_MARCAR', $nome)) . '">';
    }
}
