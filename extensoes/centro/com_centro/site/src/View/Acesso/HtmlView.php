<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\View\Acesso;

use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\OpcoesDoAcesso;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\PedirAcesso as Catalogo;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Site\Helper\DesenhoDoFormulario;
use Firjan\Component\Centro\Site\Helper\Unidades;
use Firjan\Component\Centro\Site\Model\AcessoModel;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use RuntimeException;

\defined('_JEXEC') or die;

/** "Pedir acesso" (telas 1 a 4 e 7 do mockup da fase 3) e a confirmação com o número (tela 5, RN-91). */
final class HtmlView extends BaseHtmlView
{
    /** @var array<string, string|list<string>> o que a pessoa digitou, ou os dados da conta */
    public array $dados = [];

    /** @var array<string, string> mensagem por nome de campo */
    public array $erros = [];

    /** @var list<array{valor: string, texto: string, definicao?: ?string}> */
    public array $cargos = [];

    /** @var list<array{valor: string, texto: string}> */
    public array $unidades = [];

    /** @var array<string, list<Opcao>> as opções ativas das quatro listas do acesso, pelo nome da lista */
    public array $listas = [];

    public ?OpcoesDoAcesso $marcas = null;

    /** @var array<string, mixed> número, quem recebe e se veio de uma conta */
    public array $resumo = [];

    /** RN-90: falso sem a chave da cifra; a página mostra só o aviso. */
    public bool $disponivel = true;

    public string $emailSetor = '';

    /** A ordem, os nomes e os atributos dos campos, pela configuração do formulário (RN-114). */
    public DesenhoDoFormulario $desenho;

    public function display($tpl = null): void
    {
        $modelo = $this->getModel();
        if (!$modelo instanceof AcessoModel) {
            throw new RuntimeException('Modelo do acesso ausente.');
        }
        $acesso = CentroComponent::instancia()->acesso();
        $this->disponivel = $acesso->pedir()->disponivel();
        $this->emailSetor = (string) ComponentHelper::getParams('com_centro')->get('email_setor', '');
        if ($this->getLayout() === 'enviado') {
            $this->resumo = $modelo->enviado();
        }
        // A confirmação vale uma vez; recarregada, volta o formulário.
        if ($this->resumo === []) {
            $this->setLayout('default');
            $this->prepararFormulario($modelo);
        }
        $this->getDocument()->setTitle(Text::_('COM_CENTRO_SITE_ACESSO_TITULO'));
        parent::display($tpl);
    }

    private function prepararFormulario(AcessoModel $modelo): void
    {
        $this->dados = $modelo->dados();
        $erros = $modelo->guardado()['erros'] ?? [];
        $this->erros = is_array($erros) ? $erros : [];
        $opcoes = CentroComponent::instancia()->repositorioDeOpcoes();
        $this->cargos = array_map(
            static fn (Opcao $opcao): array
                => ['valor' => (string) $opcao->id, 'texto' => $opcao->nome, 'definicao' => $opcao->complemento],
            $opcoes->ativas(Lista::Cargos)
        );
        $this->unidades = Unidades::paraEscolha();
        $this->desenho = DesenhoDoFormulario::de(Catalogo::CHAVE);
        foreach ([Lista::TiposContratacao, Lista::AcessosHub, Lista::AcessosComuns, Lista::AreasRestritas] as $lista) {
            $this->listas[$lista->value] = $opcoes->ativas($lista);
        }
        $this->marcas = CentroComponent::instancia()->acesso()->guarda()->listas->opcoes();
    }
}
