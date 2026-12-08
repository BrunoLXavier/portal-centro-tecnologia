<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\View\Pedido;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Conta;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Listas\DetalhesDaSala;
use Firjan\Component\Centro\Site\Helper\DesenhoDoFormulario;
use Firjan\Component\Centro\Site\Helper\TelaDoPedido;
use Firjan\Component\Centro\Site\Helper\Unidades;
use Firjan\Component\Centro\Site\Model\PedidoModel;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Tela 4 (layout default) e tela 5 (layout enviado); a página do evento herda os blocos comuns. */
class HtmlView extends BaseHtmlView
{
    protected const VIEW = 'pedido';
    protected const TITULO = 'COM_CENTRO_PEDIDO_TITULO';

    /** A faixa do prazo de hoje (RN-48), que vai dentro do cartão da ciência (RN-128). */
    public const PRAZO = 'COM_CENTRO_PEDIDO_PRAZO_VISITA';
    protected const ESTADO_ENVIADO = PedidoModel::ESTADO_ENVIADO;

    public Form $form;

    /** @var array<string, string> mensagem por nome de campo */
    public array $erros = [];

    /** @var list<array<string, string>> sala, início e fim das visitas aprovadas em conflito */
    public array $conflitos = [];

    /** @var array<string, string|bool> */
    public array $resumo = [];

    public string $emailSetor = '';

    /** @var list<Opcao> tipos de solicitação ativos, com a definição em "complemento" (chamado 20) */
    public array $tipos = [];

    /** @var list<Opcao> objetivos ativos, com a explicação em "complemento" (chamado 64) */
    public array $objetivos = [];

    /** @var list<array{valor: string, texto: string}> unidades de "Quem está no prédio" (chamado 59) */
    public array $unidades = [];

    /** @var list<Opcao> cargos ativos */
    public array $cargos = [];

    /** @var list<Opcao> organizações visitantes ativas (RN-05) */
    public array $organizacoes = [];

    /** @var list<Opcao> salas ativas, todas à vista (chamado 22) */
    public array $salas = [];

    /** @var array<int, array{area: ?int, lugares: ?int, endereco: string}> ficha de cada sala (RN-47) */
    public array $detalhesDasSalas = [];

    /** Gerente pode escolher sala ocupada (chamado 22). */
    public bool $ehGerente = false;

    /** @var list<Opcao> áreas de interesse ativas (RN-26) */
    public array $areas = [];

    /** @var list<Opcao> laboratórios ativos (RN-26) */
    public array $laboratorios = [];

    /** @var list<Opcao> opções de alimentação ativas (RN-28) */
    public array $alimentacoes = [];

    /** @var list<int> as alimentações que pedem dados contábeis (RN-28) */
    public array $alimentacoesComContabeis = [];

    /**
     * RN-137: os centros de custo ativos, com as unidades ligadas a cada um em data-unidades; vazia, o campo é texto.
     *
     * @var list<array{valor: string, texto: string, definicao: ?string, atributos: string}>
     */
    public array $centrosDeCusto = [];

    /**
     * RN-148: os itens contábeis e as classes de valor ativos, por campo; vazia, o campo é texto.
     *
     * @var array<string, list<array{valor: string, texto: string, definicao: ?string}>>
     */
    public array $listasContabeis = [];

    /** RN-48: dias do prazo do pedido com contratação ou peças de comunicação. */
    public int $prazoDias = 40;

    /** RN-48: dias entre hoje e o início escolhido; nulo sem início. */
    public ?int $diasAteInicio = null;

    /** @var list<string> RN-184: os horários de Começa e Termina, de HH:MM em HH:MM, pela grade das opções */
    public array $horarios = [];

    public TelaDoPedido $tela;

    /** A ordem, os nomes e os atributos pela configuração dos formulários (ADR 0008). */
    public DesenhoDoFormulario $desenho;

    /** @var list<array<string, mixed>> os cartões de visitantes que voltam ao formulário (RN-98) */
    public array $visitantes = [];

    public bool $visitantesCiente = false;

    /** RN-101: sem a chave da cifra, o campo de CPF do visitante não aparece. */
    public bool $cpfDisponivel = false;

    public function display($tpl = null): void
    {
        $this->emailSetor = (string) ComponentHelper::getParams('com_centro')->get('email_setor', '');
        if ($this->getLayout() === 'enviado') {
            $this->prepararConfirmacao();
            $this->getDocument()->setTitle(Text::_('COM_CENTRO_ENVIADO_TITULO'));
        } else {
            $this->prepararFormulario();
            $this->getDocument()->setTitle(Text::_(static::TITULO));
        }
        parent::display($tpl);
    }

    protected function prepararFormulario(): void
    {
        $modelo = $this->getModel();
        if (!$modelo instanceof PedidoModel) {
            throw new \RuntimeException('Modelo do pedido ausente.');
        }
        $this->form = $modelo->getForm();
        $guardado = $modelo->guardado();
        /** @var array<string, string> $erros */
        $erros = is_array($guardado['erros'] ?? null) ? $guardado['erros'] : [];
        /** @var list<array<string, string>> $conflitos */
        $conflitos = is_array($guardado['conflitos'] ?? null) ? $guardado['conflitos'] : [];
        $this->erros = $erros;
        $this->conflitos = $conflitos;
        $opcoes = CentroComponent::instancia()->repositorioDeOpcoes();
        $this->tipos = $opcoes->ativas(Lista::TiposSolicitacao);
        $this->objetivos = $opcoes->ativas(Lista::ObjetivosVisita);
        $this->cargos = $opcoes->ativas(Lista::Cargos);
        $this->organizacoes = $opcoes->ativas(Lista::OrganizacoesVisitantes);
        $this->unidades = Unidades::paraEscolha();
        $this->salas = $opcoes->ativas(Lista::Salas);
        $this->areas = $opcoes->ativas(Lista::AreasInteresse);
        $this->laboratorios = $opcoes->ativas(Lista::Laboratorios);
        $this->alimentacoes = $opcoes->ativas(Lista::Alimentacao);
        $this->prepararContabeis();
        $this->horarios = CentroComponent::instancia()->opcoesDoPedido()->grade->opcoes();
        $this->prepararPrazo();
        $this->detalhesDasSalas = (new DetalhesDaSala(Factory::getContainer()->get(DatabaseInterface::class)))->todas();
        $usuario = Factory::getApplication()->getIdentity();
        $this->ehGerente = $usuario !== null && !$usuario->guest
            && (new Conta((int) $usuario->id, $modelo->nomeDoCargo((int) $usuario->id)))->ehGerente;
        foreach (array_keys($this->erros) as $campo) {
            $this->form->setFieldAttribute($campo, 'class', 'is-invalid');
        }
        $this->desenho = new DesenhoDoFormulario($modelo->configuracao());
        $this->tela = new TelaDoPedido($this->form, $this->erros, $this->desenho);
        $this->prepararVisitantes(is_array($guardado['dados'] ?? null) ? $guardado['dados'] : []);
    }

    /**
     * RN-28, RN-137, RN-148: as alimentações que pedem dados contábeis, os centros de custo com as unidades ligadas e
     * as listas de itens contábeis e classes de valor.
     */
    private function prepararContabeis(): void
    {
        $doPedido = CentroComponent::instancia()->opcoesDoPedido();
        $this->alimentacoesComContabeis = $doPedido->alimentacoesComContabeis;
        $ligados = $doPedido->ligacoes->porOpcao();
        $this->centrosDeCusto = array_map(
            static fn (Opcao $opcao): array => [
                'valor' => (string) $opcao->id,
                'texto' => $opcao->nome,
                'definicao' => $opcao->complemento,
                'atributos' => 'data-unidades="' . implode(' ', $ligados[(int) $opcao->id]['unidades'] ?? []) . '"',
            ],
            CentroComponent::instancia()->repositorioDeOpcoes()->ativas(Lista::CentrosCusto)
        );
        $listas = ['item_contabil' => Lista::ItensContabeis, 'classe_valor' => Lista::ClassesValor];
        foreach ($listas as $campo => $lista) {
            $this->listasContabeis[$campo] = array_map(
                static fn (Opcao $opcao): array
                    => ['valor' => (string) $opcao->id, 'texto' => $opcao->nome, 'definicao' => $opcao->complemento],
                CentroComponent::instancia()->repositorioDeOpcoes()->ativas($lista)
            );
        }
        // Obrigatórios só quando abertos: fechados, o script os desliga e o navegador não os confere.
        foreach (['centro_custo', 'item_contabil', 'classe_valor'] as $campo) {
            $this->form->setFieldAttribute($campo, 'required', 'true');
        }
    }

    /**
     * RN-98: os cartões que voltam depois de um envio que não passou.
     *
     * @param array<string, mixed> $dados
     */
    private function prepararVisitantes(array $dados): void
    {
        $this->visitantes = array_values(array_filter((array) ($dados['visitantes'] ?? []), 'is_array'));
        $this->visitantesCiente = (string) ($dados['visitantes_ciente'] ?? '') === '1';
        $this->cpfDisponivel = CentroComponent::instancia()->acesso()->guarda()->disponivel();
    }

    /** RN-48: o prazo das opções e, quando o formulário volta com início, os dias até ele (relógio de parede). */
    private function prepararPrazo(): void
    {
        $this->prazoDias = max(1, (int) ComponentHelper::getParams('com_centro')->get('prazo_complexo_dias', 40));
        $valor = substr((string) $this->form->getValue('inicio_em'), 0, 16);
        $inicio = \DateTimeImmutable::createFromFormat('!Y-m-d H:i', $valor);
        if ($inicio === false) {
            return;
        }
        $hoje = new \DateTimeImmutable(CentroComponent::instancia()->relogio()->agora()->format('Y-m-d'));
        $this->diasAteInicio = (int) $hoje->diff($inicio->setTime(0, 0))->format('%r%a');
    }

    /** O resumo vale uma vez: recarregar a confirmação leva de volta ao formulário. */
    private function prepararConfirmacao(): void
    {
        $aplicacao = Factory::getApplication();
        if (!$aplicacao instanceof CMSApplication) {
            return;
        }
        $resumo = $aplicacao->getUserState(static::ESTADO_ENVIADO);
        $aplicacao->setUserState(static::ESTADO_ENVIADO, null);
        if (!is_array($resumo) || $resumo === []) {
            $aplicacao->redirect(Route::_('index.php?option=com_centro&view=' . static::VIEW, false));
        }
        /** @var array<string, string|bool> $resumo */
        $this->resumo = $resumo;
    }
}
