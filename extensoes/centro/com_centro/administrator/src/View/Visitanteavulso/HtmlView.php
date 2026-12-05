<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Visitanteavulso;

use Firjan\Component\Centro\Administrator\Controller\VisitanteavulsoController;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * RN-103 (tela 8 do mockup da fase 4): a recepção cadastra quem chega sem pedido. Depois de um erro, o formulário
 * volta com o que foi digitado, menos o CPF, e as mensagens por campo.
 */
final class HtmlView extends BaseHtmlView
{
    /** @var array<string, string> */
    public array $dados = [];

    /** @var array<string, string> */
    public array $erros = [];

    public bool $cpfDisponivel = false;

    public function display($tpl = null): void
    {
        $aplicacao = Factory::getApplication();
        if (!$aplicacao instanceof CMSApplication) {
            throw new RuntimeException('Só no painel.');
        }
        $guardado = $aplicacao->getUserState(VisitanteavulsoController::ESTADO, null);
        if (is_array($guardado)) {
            $this->dados = array_map('strval', (array) ($guardado['dados'] ?? []));
            $this->erros = array_map('strval', (array) ($guardado['erros'] ?? []));
            $aplicacao->setUserState(VisitanteavulsoController::ESTADO, null);
        }
        $this->dados += ['dia' => $aplicacao->getInput()->getString('dia', '')];
        $this->cpfDisponivel = CentroComponent::instancia()->acesso()->guarda()->disponivel();
        ToolbarHelper::title(Text::_('COM_CENTRO_VISITANTES_AVULSO_TITULO'));
        ToolbarHelper::back('JTOOLBAR_BACK', 'index.php?option=com_centro&view=visitantesdodia');
        parent::display($tpl);
    }
}
