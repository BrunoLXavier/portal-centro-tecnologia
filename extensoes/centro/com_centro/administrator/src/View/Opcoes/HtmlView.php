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

/** Tela 11: listas de opções (RF-01), com a coluna de listas por assunto (RN-164). */
final class HtmlView extends BaseHtmlView
{
    public Lista $lista;

    /** @var list<array{opcao: Opcao, usos: int}> */
    public array $linhas = [];

    /** @var list<Sugestao> */
    public array $sugestoes = [];

    /** @var array<string, int> */
    public array $contagens = [];

    /** @var array<string, int> */
    public array $sugestoesPorLista = [];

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
        $this->contagens = $modelo->contagens();
        $this->sugestoesPorLista = $modelo->sugestoesPorLista();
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
            $nome = Text::_('COM_CENTRO_LISTA_' . strtoupper($this->lista->value));
            $barra->addNew('opcao.add', Text::sprintf('COM_CENTRO_NOVA_OPCAO_EM', $nome));
            $barra->publish('opcoes.publish', 'COM_CENTRO_ATIVAR')->listCheck(true);
            $barra->unpublish('opcoes.unpublish', 'COM_CENTRO_DESATIVAR')->listCheck(true);
        }
        if (Factory::getApplication()->getIdentity()?->authorise('core.admin', 'com_centro')) {
            ToolbarHelper::preferences('com_centro', 550, 875, 'JCONFIG_PERMISSIONS_LABEL');
        }
    }
}
