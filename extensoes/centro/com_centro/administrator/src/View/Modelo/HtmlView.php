<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Modelo;

use Firjan\Component\Centro\Administrator\Controller\ModeloController;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\ModeloDeDocumento;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Extension\ComposicaoDosModelos;
use Firjan\Component\Centro\Administrator\Helper\NomesDosModelos;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use RuntimeException;

\defined('_JEXEC') or die;

/** RF-74: a ficha do modelo, com os marcadores achados no Word (RN-153). */
final class HtmlView extends BaseHtmlView
{
    public ?ModeloDeDocumento $modelo = null;
    /** @var array<string, mixed> o que a pessoa enviou da última vez, quando o salvar recusou */
    public array $enviado = [];
    /** @var array<string, string> o nome de cada campo livre, por "formulario|campo" */
    public array $campos = [];
    /** @var array<string, string> o nome de cada origem possível do campo do modelo, por valor */
    public array $origens = [];

    public function display($tpl = null): void
    {
        NomesDosModelos::carregarIdioma();
        $aplicacao = Factory::getApplication();
        $composicao = CentroComponent::instancia()->modelos();
        $id = $aplicacao->getInput()->getInt('id', 0);
        $this->modelo = $id > 0 ? $composicao->repositorio()->modelo($id) : null;
        if ($id > 0 && $this->modelo === null) {
            throw new RuntimeException(Text::_('COM_CENTRO_DOCUMENTO_NAO_ENCONTRADO'), 404);
        }
        $estado = $aplicacao instanceof CMSApplication ? $aplicacao->getUserState(ModeloController::ESTADO) : null;
        $this->enviado = is_array($estado) ? $estado : [];
        $this->campos = $this->camposLivres($composicao, $id);
        if ($this->modelo !== null) {
            foreach ($composicao->campos()->origens($this->modelo->formulario, $this->modelo->campo) as $origem) {
                $this->origens[$origem->valor] = NomesDosModelos::origem($origem);
            }
        }
        $aplicacao->getInput()->set('hidemainmenu', true);
        ToolbarHelper::title(Text::_($this->modelo === null ? 'COM_CENTRO_MODELO_NOVO' : 'COM_CENTRO_MODELO_EDITAR'));
        ToolbarHelper::apply('modelo.apply');
        ToolbarHelper::save('modelo.save');
        ToolbarHelper::cancel('modelo.cancel', $this->modelo === null ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');

        parent::display($tpl);
    }

    /** @return array<string, string> os campos sem modelo, mais o do próprio modelo (RN-152: um modelo por campo) */
    private function camposLivres(ComposicaoDosModelos $composicao, int $id): array
    {
        $usados = [];
        foreach ($composicao->repositorio()->todos() as $outro) {
            if ($outro->id !== $id) {
                $usados[] = $outro->formulario . '|' . $outro->campo;
            }
        }
        $livres = [];
        foreach ($composicao->campos()->todos() as $campo) {
            $chave = $campo->formulario . '|' . $campo->campo;
            if (!in_array($chave, $usados, true)) {
                $livres[$chave] = NomesDosModelos::campo($campo);
            }
        }

        return $livres;
    }
}
