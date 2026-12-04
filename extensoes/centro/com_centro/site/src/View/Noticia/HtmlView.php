<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\View\Noticia;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Noticias\EdicoesDaConecta;
use Firjan\Component\Centro\Site\Helper\Noticia;
use Firjan\Component\Centro\Site\Model\NoticiaModel;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** Tela 7 (layout default) e a confirmação (layout enviado), no padrão do pedido de visita (RN-30, RN-39). */
final class HtmlView extends BaseHtmlView
{
    /** @var array<string, mixed> */
    public array $dados = [];

    /** @var array<string, string> mensagem por nome de campo */
    public array $erros = [];

    /** @var list<object{id: int, title: string, level: int}> */
    public array $categorias = [];

    /** @var array<int, string> rótulo de cada edição aberta, pelo ID */
    public array $edicoes = [];

    /** @var list<Opcao> cargos ativos (RN-37) */
    public array $cargos = [];

    public string $prazo = '';

    public string $emailSetor = '';

    /** @var array<string, string|bool> */
    public array $resumo = [];

    public function display($tpl = null): void
    {
        $this->emailSetor = (string) ComponentHelper::getParams('com_centro')->get('email_setor', '');
        if ($this->getLayout() === 'enviado') {
            $this->prepararConfirmacao();
            $this->getDocument()->setTitle(Text::_('COM_CENTRO_NOTICIA_ENVIADA_TITULO'));
        } else {
            $this->prepararFormulario();
            $this->getDocument()->setTitle(Text::_('COM_CENTRO_NOTICIA_TITULO'));
        }
        parent::display($tpl);
    }

    private function prepararFormulario(): void
    {
        $modelo = $this->getModel();
        if (!$modelo instanceof NoticiaModel) {
            throw new \RuntimeException('Modelo da notícia ausente.');
        }
        $this->dados = $modelo->dados();
        /** @var array<string, string> $erros */
        $erros = is_array($modelo->guardado()['erros'] ?? null) ? $modelo->guardado()['erros'] : [];
        $this->erros = $erros;
        $this->categorias = Noticia::categoriasDaPauta();
        $this->cargos = CentroComponent::instancia()->repositorioDeOpcoes()->ativas(Lista::Cargos);
        foreach (CentroComponent::instancia()->edicoes()->abertas() as $edicao) {
            $this->edicoes[(int) $edicao->id] = EdicoesDaConecta::rotulo($edicao);
        }
        // RN-35: o prazo da próxima edição, configurável nas opções do site.
        $proxima = Factory::getDate('first day of next month', Factory::getApplication()->get('offset'));
        $mes = mb_strtolower((string) HTMLHelper::_('date', $proxima->toSql(), 'F'));
        $dia = (int) ComponentHelper::getParams('com_centro')->get('prazo_pautas_dia', 5);
        $this->prazo = Text::sprintf('COM_CENTRO_NOTICIA_PRAZO', $mes, $dia);
    }

    /** O resumo vale uma vez: recarregar a confirmação leva de volta ao formulário. */
    private function prepararConfirmacao(): void
    {
        $aplicacao = Factory::getApplication();
        if (!$aplicacao instanceof CMSApplication) {
            return;
        }
        $resumo = $aplicacao->getUserState(NoticiaModel::ESTADO_ENVIADO);
        $aplicacao->setUserState(NoticiaModel::ESTADO_ENVIADO, null);
        if (!is_array($resumo) || $resumo === []) {
            $aplicacao->redirect(Route::_('index.php?option=com_centro&view=noticia', false));
        }
        /** @var array<string, string|bool> $resumo */
        $this->resumo = $resumo;
    }
}
