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

    /** A chave do título da página, que muda com o item de Minha área (RN-96). */
    public string $titulo = 'COM_CENTRO_MINHAS_VISITAS_TITULO';

    /** A chave do texto da lista vazia de visitas ou de eventos. */
    public string $vazio = 'COM_CENTRO_MEUS_ENVIOS_NENHUMA_VISITA';

    public function display($tpl = null): void
    {
        $modelo = $this->getModel();
        $usuario = Factory::getApplication()->getIdentity();
        if (!$modelo instanceof MeusenviosModel || $usuario === null || $usuario->guest) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        // RN-63, RN-96: Minhas manutenções e Meus acessos, só da conta que entrou, nunca por um ID do endereço.
        if (in_array($this->getLayout(), ['manutencoes', 'acessos', 'solicitacoes'], true)) {
            $this->exibirSolicitacoes((int) $usuario->id, $tpl);

            return;
        }
        // Minhas visitas (default), Meus eventos (eventos) e Minhas notícias (noticias), páginas separadas.
        $entrada = Factory::getApplication()->getInput();
        $deNoticias = $this->getLayout() === 'noticias';
        $deEventos = $this->getLayout() === 'eventos';
        $this->titulo = $deEventos ? 'COM_CENTRO_MEUS_EVENTOS_TITULO' : 'COM_CENTRO_MINHAS_VISITAS_TITULO';
        $this->vazio = $deEventos ? 'COM_CENTRO_MEUS_ENVIOS_NENHUM_EVENTO' : 'COM_CENTRO_MEUS_ENVIOS_NENHUMA_VISITA';
        $this->lista = ListaDaTela::ler($entrada, $deNoticias ? 'noticias' : 'visitas');
        $busca = $this->lista->busca;
        $limite = $this->lista->limite;
        if ($deNoticias) {
            $this->pautas = $this->lista->cortar($modelo->pautas((int) $usuario->id, $busca, $limite));
        } else {
            $natureza = $deEventos ? 'evento' : 'visita';
            $this->visitas = $this->lista->cortar($modelo->visitas((int) $usuario->id, $busca, $limite, $natureza));
            $this->lembretes = Lembretes::daContaAtual();
        }
        $titulo = $deNoticias ? 'COM_CENTRO_MINHAS_NOTICIAS_TITULO' : $this->titulo;
        $this->getDocument()->setTitle(Text::_($titulo));
        parent::display($tpl);
    }

    /** "solicitacoes" é o endereço antigo, que mostra o mesmo que Minhas manutenções (RN-96). */
    private function exibirSolicitacoes(int $contaId, ?string $tpl): void
    {
        $centro = CentroComponent::instancia();
        $deAcessos = $this->getLayout() === 'acessos';
        $this->solicitacoes = $deAcessos ? [] : $centro->manutencao()->minhasSolicitacoes()->executar($contaId);
        $this->acessos = $deAcessos ? $centro->acesso()->meusAcessos()->executar($contaId) : [];
        $this->titulo = $deAcessos ? 'COM_CENTRO_MEUS_ACESSOS_TITULO' : 'COM_CENTRO_MINHAS_MANUTENCOES_TITULO';
        $this->setLayout($deAcessos ? 'acessos' : 'manutencoes');
        $this->getDocument()->setTitle(Text::_($this->titulo));
        parent::display($tpl);
    }
}
