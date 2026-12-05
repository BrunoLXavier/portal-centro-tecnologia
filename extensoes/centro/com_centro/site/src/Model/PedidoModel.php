<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Model;

use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\Visitantes;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\ConferenciaAjustada;
use Firjan\Component\Centro\Administrator\Aplicacao\Pedidos\Solicitante;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\ListaDeVisitantes;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DadosDaVisita;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PedidoDeVisita;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ResultadoDoPedido;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\VisitaPublica;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\ConfiguracaoEfetiva;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Visitas\OrganizacoesDaVisita;
use Firjan\Component\Centro\Site\Helper\Formato;
use Firjan\Component\Centro\Site\Helper\FormularioAjustado;
use Firjan\Component\Centro\Site\Helper\Perfil;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\Model\FormModel;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** Tela 4 e 5: o formulário, o que volta para ele depois do envio e o resumo da confirmação. */
class PedidoModel extends FormModel
{
    public const FORMULARIO = 'pedido';
    /** A chave do formulário na configuração dos formulários (ADR 0008). */
    public const CATALOGO = 'visita';
    public const ESTADO_FORMULARIO = 'com_centro.pedido.formulario';
    public const ESTADO_ENVIADO = 'com_centro.pedido.enviado';

    /** @var ?array<string, mixed> */
    private ?array $guardado = null;

    private ?ConfiguracaoEfetiva $configuracao = null;

    /** @param array<string, mixed> $data */
    public function getForm($data = [], $loadData = true): Form
    {
        $form = $this->loadForm(
            'com_centro.' . static::FORMULARIO,
            static::FORMULARIO,
            ['control' => 'jform', 'load_data' => $loadData]
        );
        $configuracao = $this->configuracao();
        FormularioAjustado::aplicar($form, $configuracao);
        $solicitante = $configuracao->comum(Solicitante::COMUM);
        if ($solicitante !== null) {
            FormularioAjustado::aplicar($form, $solicitante, ['nome' => 'demandante']);
        }

        return $form;
    }

    /** A configuração do formulário (ADR 0008), lida uma vez por requisição. */
    public function configuracao(): ConfiguracaoEfetiva
    {
        if ($this->configuracao === null) {
            $this->configuracao = (CentroComponent::instancia()->formularios()->consultar())(static::CATALOGO)
                ?? throw new \RuntimeException('Formulário sem catálogo: ' . static::CATALOGO);
        }

        return $this->configuracao;
    }

    /**
     * Foco 3: os visitantes não passam pelo filtro do Joomla; o campo desligado sai de cada cartão aqui.
     *
     * @param array<string, mixed> $dados
     * @return array<string, mixed>
     */
    public function semDesligados(array $dados): array
    {
        $visitantes = $this->configuracao()->comum(Visitantes::CHAVE);
        if ($visitantes !== null && is_array($dados['visitantes'] ?? null)) {
            $dados['visitantes'] = array_map(
                static fn (mixed $cartao): mixed => is_array($cartao)
                    ? $visitantes->descartarDesligados($cartao)
                    : $cartao,
                $dados['visitantes']
            );
        }

        return $this->configuracao()->descartarDesligados($dados);
    }

    /**
     * @param array<string, mixed> $dados
     * @return array<string, mixed>
     */
    public function filtrar(array $dados): array
    {
        $filtrados = $this->getForm([], false)->filter($dados);

        return is_array($filtrados) ? $filtrados : [];
    }

    /**
     * Campo obrigatório vazio ou opção que não está na lista (envio forjado ou opção desativada no meio).
     *
     * @param array<string, mixed> $dados
     * @return array<string, string>
     */
    public function errosDoFormulario(array $dados): array
    {
        $erros = [];
        foreach ($this->getForm([], false)->getFieldset() as $campo) {
            $nome = (string) $campo->getAttribute('name');
            $resultado = $campo->validate($dados[$nome] ?? null);
            if ($resultado instanceof \Throwable) {
                $erros[$nome] = $resultado->getMessage();
            }
        }

        // RN-98: os visitantes vêm fora do formulário do Joomla e são conferidos aqui, antes de gravar o pedido.
        return $erros + $this->comAjustes(ListaDeVisitantes::doFormulario($dados)->erros(), $dados);
    }

    /**
     * RN-120: cada cartão de visitante pela configuração do bloco comum.
     *
     * @param array<string, string> $erros
     * @param array<string, mixed> $dados
     * @return array<string, string>
     */
    private function comAjustes(array $erros, array $dados): array
    {
        $visitantes = $this->configuracao()->comum(Visitantes::CHAVE);
        foreach ($visitantes === null ? [] : (array) ($dados['visitantes'] ?? []) as $indice => $cartao) {
            $conferencia = new ConferenciaAjustada($visitantes, [], "visitantes.{$indice}.");
            $erros = $conferencia->juntar($erros, is_array($cartao) ? $cartao : []);
        }

        return $erros;
    }

    /**
     * O que volta para o formulário depois de um envio que não passou; lido uma vez e apagado.
     *
     * @return array<string, mixed> com dados, erros e conflitos
     */
    public function guardado(): array
    {
        if ($this->guardado === null) {
            $aplicacao = Factory::getApplication();
            if (!$aplicacao instanceof CMSApplication) {
                return [];
            }
            $guardado = $aplicacao->getUserState(static::ESTADO_FORMULARIO, []);
            $aplicacao->setUserState(static::ESTADO_FORMULARIO, null);
            $this->guardado = is_array($guardado) ? $guardado : [];
        }

        return $this->guardado;
    }

    /**
     * Só sala e horário, já formatados: o aviso nunca leva dado de quem pediu a outra visita (RN-18).
     *
     * @param list<VisitaPublica> $conflitos
     * @return list<array<string, string>>
     */
    public function conflitosParaATela(array $conflitos): array
    {
        return array_map(static fn (VisitaPublica $visita): array => [
            'sala' => (string) $visita->sala,
            'inicio' => Formato::instanteCurto($visita->intervalo->inicio),
            'fim' => Formato::instanteCurto($visita->intervalo->fim),
        ], $conflitos);
    }

    /**
     * Tela 5: o que a pessoa pediu, com os nomes das opções; o mesmo para o envio descartado (RN-23).
     *
     * @return array<string, string|bool>
     */
    public function resumo(PedidoDeVisita $pedido, ResultadoDoPedido $resultado): array
    {
        return [
            'email' => $pedido->quem->email,
            'quando' => self::quando($pedido->inicioEm, $pedido->fimEm),
            'organizacao' => OrganizacoesDaVisita::juntar(implode("\n", array_merge(
                array_map(fn (int $id): string => $this->nomeOuTexto($id, ''), $pedido->organizacoes),
                $pedido->organizacoesTexto
            ))),
            'sala' => $pedido->salaId === null ? '' : $this->nomeOuTexto($pedido->salaId, ''),
            'objetivo' => $this->nomeOuTexto($pedido->objetivoId, $pedido->objetivoTexto),
            'conflito' => $resultado->conflitos !== [],
        ];
    }

    /** O período do resumo; vazio quando não se lê, como no envio de robô (RN-23). */
    public static function quando(string $inicioEm, string $fimEm): string
    {
        $instantes = (new DadosDaVisita(['inicio_em' => $inicioEm, 'fim_em' => $fimEm]))->instantes();

        return $instantes === null ? '' : Formato::periodo(...$instantes);
    }

    /** Os campos de quem pede, do período, do apoio e da ciência são os mesmos do pedido de evento. */
    protected function preprocessForm(Form $form, $data, $group = 'content'): void
    {
        $form->loadFile('pedido_comum');
        parent::preprocessForm($form, $data, $group);
    }

    /** @return array<string, mixed> */
    protected function loadFormData(): array
    {
        $dados = $this->guardado()['dados'] ?? [];
        if (is_array($dados) && $dados !== []) {
            return $dados;
        }
        // O tipo das opções do componente já vem marcado; a pessoa pode trocar (chamado 20).
        $tipo = (int) ComponentHelper::getParams('com_centro')->get('tipo_solicitacao_padrao', 0);

        return $this->dadosDaConta() + ($tipo > 0 ? ['tipo_id' => (string) $tipo] : []);
    }

    /**
     * RN-22: logado, nome, e-mail e cargo do perfil já vêm preenchidos e podem ser corrigidos.
     *
     * @return array<string, mixed>
     */
    private function dadosDaConta(): array
    {
        $usuario = Factory::getApplication()->getIdentity();
        if ($usuario === null || $usuario->guest) {
            return [];
        }

        return [
            'demandante' => $usuario->name,
            'email' => $usuario->email,
            'cargo_id' => Perfil::cargo((int) $usuario->id),
        ] + Perfil::unidade((int) $usuario->id) + Perfil::telefone((int) $usuario->id);
    }

    /** O nome do cargo do perfil, para saber se a conta é de gerente (chamado 22). */
    public function nomeDoCargo(int $usuarioId): ?string
    {
        $id = (int) Perfil::cargo($usuarioId);
        $opcao = $id > 0 ? CentroComponent::instancia()->repositorioDeOpcoes()->opcao($id) : null;

        return $opcao?->nome;
    }

    private function nomeOuTexto(int $opcaoId, string $texto): string
    {
        if ($opcaoId === PedidoDeVisita::NAO_ESTA_NA_LISTA) {
            return $texto;
        }
        $opcao = CentroComponent::instancia()->repositorioDeOpcoes()->opcao($opcaoId);
        if ($opcao === null) {
            return '';
        }

        return $opcao->complemento === null ? $opcao->nome : "{$opcao->nome}, {$opcao->complemento}";
    }
}
