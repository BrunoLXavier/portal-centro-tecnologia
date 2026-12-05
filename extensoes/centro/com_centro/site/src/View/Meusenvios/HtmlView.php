<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\View\Meusenvios;

use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\AcessoResumido;
use Firjan\Component\Centro\Administrator\Aplicacao\Manutencao\Solicitacao;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Lembrete;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Site\Helper\Lembretes;
use Firjan\Component\Centro\Site\Helper\ListaDaTela;
use Firjan\Component\Centro\Site\Model\MeusenviosModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

\defined('_JEXEC') or die;

/** Tela 8: só para quem entrou; o DisplayController manda quem não entrou para a tela de entrar. */
final class HtmlView extends BaseHtmlView
{
    /** @var list<object> */
    public array $visitas = [];

    /** @var list<object> */
    public array $pautas = [];

    /** @var list<Solicitacao> Minhas solicitações (RN-63) */
    public array $solicitacoes = [];

    /** @var list<AcessoResumido> os pedidos de acesso em Minhas solicitações (RN-63, fase 3) */
    public array $acessos = [];

    /** @var list<Lembrete> "Contar como foi" (RN-54) */
    public array $lembretes = [];

    /** Busca e limite da lista desta página (RF-53) */
    public ListaDaTela $lista;

    public function display($tpl = null): void
    {
        $modelo = $this->getModel();
        $usuario = Factory::getApplication()->getIdentity();
        if (!$modelo instanceof MeusenviosModel || $usuario === null || $usuario->guest) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        // RN-63: Minhas solicitações, só da conta que entrou, nunca por um ID do endereço.
        if ($this->getLayout() === 'solicitacoes') {
            $this->solicitacoes = CentroComponent::instancia()->manutencao()->minhasSolicitacoes()
                ->executar((int) $usuario->id);
            $this->acessos = CentroComponent::instancia()->acesso()->meusAcessos()->executar((int) $usuario->id);
            $this->getDocument()->setTitle(Text::_('COM_CENTRO_MINHAS_SOLICITACOES_TITULO'));
            parent::display($tpl);

            return;
        }
        // Minhas visitas (layout default) e Minhas notícias (layout noticias), páginas separadas (achado 82).
        $entrada = Factory::getApplication()->getInput();
        $deNoticias = $this->getLayout() === 'noticias';
        $this->lista = ListaDaTela::ler($entrada, $deNoticias ? 'noticias' : 'visitas');
        $busca = $this->lista->busca;
        $limite = $this->lista->limite;
        if ($deNoticias) {
            $this->pautas = $this->lista->cortar($modelo->pautas((int) $usuario->id, $busca, $limite));
        } else {
            $this->visitas = $this->lista->cortar($modelo->visitas((int) $usuario->id, $busca, $limite));
            $this->lembretes = Lembretes::daContaAtual();
        }
        $titulo = $deNoticias ? 'COM_CENTRO_MINHAS_NOTICIAS_TITULO' : 'COM_CENTRO_MINHAS_VISITAS_TITULO';
        $this->getDocument()->setTitle(Text::_($titulo));
        parent::display($tpl);
    }
}
