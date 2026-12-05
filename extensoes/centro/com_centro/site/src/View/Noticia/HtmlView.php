<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\View\Noticia;

use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\EnviarNoticia as Catalogo;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Site\Helper\DesenhoDoFormulario;
use Firjan\Component\Centro\Site\Helper\Noticia;
use Firjan\Component\Centro\Site\Helper\Unidades;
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

    /** @var list<array{valor: string, texto: string, definicao: string}> categorias, com o resumo (chamado 69) */
    public array $categorias = [];

    /** @var list<array{valor: string, texto: string}> cargos ativos (RN-37) */
    public array $cargos = [];

    /** @var list<array{valor: string, texto: string}> unidades de "Quem está no prédio" (chamado 65) */
    public array $unidades = [];

    public string $prazo = '';

    /** @var list<array{valor: string, texto: string}> pedidos realizados da conta (RN-53) */
    public array $pedidos = [];

    /** @var list<array{valor: string, texto: string}> formatos de evento externo (RN-53) */
    public array $formatos = [];

    /** @var list<array{valor: string, texto: string}> participações em evento externo (RN-53) */
    public array $participacoes = [];

    /** Só quem entrou conta sobre um pedido seu (RN-53). */
    public bool $entrou = false;

    public string $emailSetor = '';

    /** A ordem, os nomes e os atributos dos campos, pela configuração do formulário (RN-114). */
    public DesenhoDoFormulario $desenho;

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
        $this->categorias = array_map(static fn (object $categoria): array => [
            'valor' => (string) $categoria->id,
            'texto' => str_repeat('– ', max(0, (int) $categoria->level - 2)) . $categoria->title,
            // A descrição da categoria, editável em Conteúdo › Categorias, vira o resumo de cada opção.
            'definicao' => trim(html_entity_decode(strip_tags((string) $categoria->description))),
        ], Noticia::categoriasDaPauta());
        $this->cargos = array_map(
            static fn (Opcao $opcao): array => ['valor' => (string) $opcao->id, 'texto' => $opcao->nome],
            CentroComponent::instancia()->repositorioDeOpcoes()->ativas(Lista::Cargos)
        );
        $this->unidades = Unidades::paraEscolha();
        $this->desenho = DesenhoDoFormulario::de(Catalogo::CHAVE);
        $this->prepararSobre($modelo);
        // RN-35: o prazo da próxima edição, configurável nas opções do site.
        $proxima = Factory::getDate('first day of next month', Factory::getApplication()->get('offset'));
        $mes = mb_strtolower((string) HTMLHelper::_('date', $proxima->toSql(), 'F'));
        $dia = (int) ComponentHelper::getParams('com_centro')->get('prazo_pautas_dia', 5);
        $this->prazo = Text::sprintf('COM_CENTRO_NOTICIA_PRAZO', $mes, $dia);
    }

    /** RN-53: as escolhas de "Sobre o quê?". */
    private function prepararSobre(NoticiaModel $modelo): void
    {
        $usuario = Factory::getApplication()->getIdentity();
        $this->entrou = $usuario !== null && !$usuario->guest;
        $this->pedidos = $this->entrou ? $modelo->pedidosParaContar((int) $usuario->id) : [];
        $opcoes = CentroComponent::instancia()->repositorioDeOpcoes();
        $escolhas = static fn (Lista $lista): array => array_map(
            static fn (Opcao $opcao): array => ['valor' => (string) $opcao->id, 'texto' => $opcao->nome],
            $opcoes->ativas($lista)
        );
        $this->formatos = $escolhas(Lista::FormatosEventoExterno);
        $this->participacoes = $escolhas(Lista::Participacoes);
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
