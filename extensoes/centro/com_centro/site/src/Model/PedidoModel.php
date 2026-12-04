<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Model;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PedidoDeVisita;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ResultadoDoPedido;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\VisitaPublica;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Site\Helper\Formato;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\Model\FormModel;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** Tela 4 e 5: o formulário, o que volta para ele depois do envio e o resumo da confirmação. */
final class PedidoModel extends FormModel
{
    public const ESTADO_FORMULARIO = 'com_centro.pedido.formulario';
    public const ESTADO_ENVIADO = 'com_centro.pedido.enviado';

    /** @var ?array<string, mixed> */
    private ?array $guardado = null;

    /** @param array<string, mixed> $data */
    public function getForm($data = [], $loadData = true): Form
    {
        return $this->loadForm('com_centro.pedido', 'pedido', ['control' => 'jform', 'load_data' => $loadData]);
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
            $guardado = $aplicacao->getUserState(self::ESTADO_FORMULARIO, []);
            $aplicacao->setUserState(self::ESTADO_FORMULARIO, null);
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
            'inicio' => Formato::hora($visita->intervalo->inicio->format('H:i')),
            'fim' => Formato::hora($visita->intervalo->fim->format('H:i')),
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
            'email' => $pedido->email,
            'quando' => Formato::dia($pedido->data) . ', '
                . Formato::horario($pedido->inicio, $pedido->fim),
            'organizacao' => $this->nomeOuTexto($pedido->organizacaoId, $pedido->organizacaoTexto),
            'sala' => $pedido->salaId === null ? '' : $this->nomeOuTexto($pedido->salaId, ''),
            'objetivo' => $this->nomeOuTexto($pedido->objetivoId, $pedido->objetivoTexto),
            'conflito' => $resultado->conflitos !== [],
        ];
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
            'cargo_id' => $this->cargoDoPerfil((int) $usuario->id),
        ];
    }

    /** O nome do cargo do perfil, para saber se a conta é de gerente (chamado 22). */
    public function nomeDoCargo(int $usuarioId): ?string
    {
        $id = (int) $this->cargoDoPerfil($usuarioId);
        $opcao = $id > 0 ? CentroComponent::instancia()->repositorioDeOpcoes()->opcao($id) : null;

        return $opcao?->nome;
    }

    private function cargoDoPerfil(int $usuarioId): ?string
    {
        $banco = $this->getDatabase();
        $consulta = $banco->getQuery(true)
            ->select('v.value')
            ->from($banco->quoteName('#__fields_values', 'v'))
            ->join('INNER', $banco->quoteName('#__fields', 'f'), 'f.id = v.field_id')
            ->where("f.context = 'com_users.user'")
            ->where("f.name = 'cargo'")
            ->where('v.item_id = :usuario')
            ->bind(':usuario', $usuarioId, ParameterType::INTEGER);
        $valor = $banco->setQuery($consulta)->loadResult();

        return $valor === null ? null : (string) $valor;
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
