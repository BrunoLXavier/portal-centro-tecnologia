<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Modelos;

use Firjan\Component\Centro\Administrator\Dominio\Modelos\ModeloDeDocumento;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Helper\NomesDosModelos;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

/** RF-74: a aba Modelos de documentos de Cadastros, com busca pelo nome e o aviso do conversor (RN-159). */
final class HtmlView extends BaseHtmlView
{
    /** @var list<ModeloDeDocumento> */
    public array $modelos = [];
    /** @var array<string, string> o nome do campo de cada modelo, por "formulario|campo" */
    public array $campos = [];
    public string $busca = '';
    public bool $conversorNoAr = true;

    public function display($tpl = null): void
    {
        NomesDosModelos::carregarIdioma();
        $composicao = CentroComponent::instancia()->modelos();
        $this->busca = trim(Factory::getApplication()->getInput()->getString('busca', ''));
        $this->modelos = $composicao->repositorio()->todos($this->busca);
        foreach ($composicao->campos()->todos() as $campo) {
            $this->campos[$campo->formulario . '|' . $campo->campo] = NomesDosModelos::campo($campo);
        }
        $this->conversorNoAr = $composicao->conversor()->disponivel();
        ToolbarHelper::title(Text::_('COM_CENTRO_MODELOS'));
        $barra = Toolbar::getInstance();
        $barra->addNew('modelo.add', 'COM_CENTRO_MODELO_NOVO');
        $barra->delete('modelos.delete', 'JTOOLBAR_DELETE')->message('COM_CENTRO_MODELOS_CONFIRMA_APAGAR')
            ->listCheck(true);

        parent::display($tpl);
    }
}
