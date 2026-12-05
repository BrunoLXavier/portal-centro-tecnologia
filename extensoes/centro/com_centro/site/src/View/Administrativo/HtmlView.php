<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\View\Administrativo;

use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\PedidoAdministrativo as Catalogo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Site\Helper\CamposDoCaminho;
use Firjan\Component\Centro\Site\Helper\DesenhoDoFormulario;
use Firjan\Component\Centro\Site\Helper\Unidades;
use Firjan\Component\Centro\Site\Model\AdministrativoModel;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * "Pedido administrativo" (telas 1 a 4 do mockup da fase 5): Solicitante, Coordenação (RN-134), o tipo com o texto
 * breve e o caminho de cada tipo; e a confirmação com o número.
 */
final class HtmlView extends BaseHtmlView
{
    /** @var array<string, string> os campos do Solicitante, da Coordenação e do tipo */
    public array $dados = [];

    /** @var array<string, string> mensagem por nome de campo */
    public array $erros = [];

    /** @var list<array{valor: string, texto: string, definicao?: ?string}> */
    public array $cargos = [];

    /** @var list<array{valor: string, texto: string}> */
    public array $unidades = [];

    /** @var list<array{valor: string, texto: string, atributos: string}> com as unidades de cada uma (RN-134) */
    public array $coordenacoes = [];

    /** @var list<TipoAdministrativo> os tipos que o site já atende, na ordem do Forms */
    public array $tipos = [];

    /** @var array<string, string> o texto breve de cada tipo (RN-106) */
    public array $textos = [];

    public ?CamposDoCaminho $campos = null;

    public DesenhoDoFormulario $desenho;

    /** @var array<string, string> os "Dados para viagem" da conta, mascarados (RN-113) */
    public array $viajante = [];

    /** @var array<string, mixed> número, tipo e se veio de uma conta */
    public array $resumo = [];

    public string $emailSetor = '';

    public function display($tpl = null): void
    {
        $modelo = $this->getModel();
        if (!$modelo instanceof AdministrativoModel) {
            throw new RuntimeException('Modelo do administrativo ausente.');
        }
        $this->emailSetor = (string) ComponentHelper::getParams('com_centro')->get('email_setor', '');
        if ($this->getLayout() === 'enviado') {
            $this->resumo = $modelo->enviado();
        }
        // A confirmação vale uma vez; recarregada, volta o formulário.
        if ($this->resumo === []) {
            $this->setLayout('default');
            $this->prepararFormulario($modelo);
        }
        $this->getDocument()->setTitle(Text::_('COM_CENTRO_SITE_ADM_TITULO'));
        parent::display($tpl);
    }

    private function prepararFormulario(AdministrativoModel $modelo): void
    {
        [$this->dados, $caminho] = $modelo->dados();
        $erros = $modelo->guardado()['erros'] ?? [];
        $this->erros = is_array($erros) ? array_map('strval', $erros) : [];
        $administrativo = CentroComponent::instancia()->administrativo();
        $this->tipos = $administrativo->caminhos()->tipos();
        $this->textos = $administrativo->textos()->todos();
        $opcoes = CentroComponent::instancia()->repositorioDeOpcoes();
        $paraEscolha = static fn (Lista $lista): array => array_map(
            static fn (Opcao $opcao): array => ['valor' => (string) $opcao->id, 'texto' => $opcao->nome],
            $opcoes->ativas($lista)
        );
        $this->cargos = array_map(
            static fn (Opcao $opcao): array
                => ['valor' => (string) $opcao->id, 'texto' => $opcao->nome, 'definicao' => $opcao->complemento],
            $opcoes->ativas(Lista::Cargos)
        );
        $this->unidades = Unidades::paraEscolha();
        $this->coordenacoes = self::coordenacoes($administrativo->guarda()->predio->coordenacoesPorUnidade());
        $listas = [];
        foreach ([Lista::Rubricas, Lista::CentrosCusto, Lista::LocaisEntrega] as $lista) {
            $listas[$lista->value] = $paraEscolha($lista);
        }
        $ligados = $administrativo->guarda()->predio->centrosDeCusto()->porOpcao();
        $listas[Lista::CentrosCusto->value] = array_map(
            static fn (array $opcao): array
                => $opcao + ['atributos' => self::ligacoes($ligados[(int) $opcao['valor']] ?? null)],
            $listas[Lista::CentrosCusto->value]
        );
        $this->desenho = DesenhoDoFormulario::de(Catalogo::CHAVE);
        $this->campos = new CamposDoCaminho($caminho, $this->erros, $listas, $this->desenho);
        $usuario = Factory::getApplication()->getIdentity();
        $daConta = $usuario === null || $usuario->guest ? null
            : $administrativo->dadosDeViagem()->ler((int) $usuario->id);
        // RN-113 (tela 6 do mockup): a data de nascimento aparece inteira; os outros, só nos últimos caracteres.
        foreach ($daConta === null ? [] : $daConta->valores as $campo => $valor) {
            $this->viajante[$campo] = $campo === 'nascimento'
                ? implode('/', array_reverse(explode('-', $valor)))
                : str_repeat('•', max(0, mb_strlen($valor) - 3)) . mb_substr($valor, -3);
        }
    }

    /**
     * Uma escolha por coordenação, com as unidades dos gestores dela em data-unidades, para o script filtrar.
     *
     * @param array<int, list<string>> $porUnidade
     * @return list<array{valor: string, texto: string, atributos: string}>
     */
    private static function coordenacoes(array $porUnidade): array
    {
        $unidades = [];
        foreach ($porUnidade as $unidade => $nomes) {
            foreach ($nomes as $nome) {
                $unidades[$nome][] = $unidade;
            }
        }

        return array_map(
            static fn (string $nome): array => [
                'valor' => $nome,
                'texto' => $nome,
                'atributos' => 'data-unidades="' . implode(' ', $unidades[$nome]) . '"',
            ],
            array_map('strval', array_keys($unidades))
        );
    }

    /**
     * RN-137: as unidades e as coordenações ligadas ao centro de custo, para o script mostrar só os de quem pede.
     *
     * @param ?array{unidades: list<int>, coordenacoes: list<array{int, string}>} $ligacoes
     */
    private static function ligacoes(?array $ligacoes): string
    {
        if ($ligacoes === null) {
            return '';
        }

        return 'data-unidades="' . implode(' ', $ligacoes['unidades']) . '" data-coordenacoes="'
            . htmlspecialchars((string) json_encode($ligacoes['coordenacoes'], JSON_UNESCAPED_UNICODE)) . '"';
    }
}
