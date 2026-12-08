<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Field;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PedidoDeVisita;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Dominio\Listas\RespostaOutro;
use Firjan\Component\Centro\Administrator\Dominio\Predio\CargoDeGestor;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * Seleção de uma lista de opções: <field type="listacentro" lista="Salas"/>. Mostra as ativas e,
 * no registro que já guarda uma opção desativada, mantém essa opção à vista (RN-03). Com
 * naoestanalista="true", nas listas que aceitam, termina com "Não está na lista" (RN-04). Com semgestores="true"
 * (cargo do perfil), deixa de fora Coordenador e Gerente (RN-145).
 */
final class ListacentroField extends ListField
{
    /** @var string */
    protected $type = 'Listacentro';

    /** @return array<object> */
    protected function getOptions(): array
    {
        $lista = Lista::tryFrom((string) $this->element['lista']);
        if ($lista === null) {
            return parent::getOptions();
        }
        $repositorio = CentroComponent::instancia()->repositorioDeOpcoes();
        $opcoes = $repositorio->ativas($lista);
        $opcoes = [...$opcoes, ...$this->opcoesGravadasInativas($lista)];
        // RN-145: no perfil, Coordenador e Gerente vêm da ficha do gestor; a lista não os oferece.
        if ((string) $this->element['semgestores'] === 'true') {
            $opcoes = array_values(array_filter(
                $opcoes,
                static fn (Opcao $opcao): bool => !CargoDeGestor::reservado($opcao->nome)
            ));
        }
        // O campo também aparece em formulários de outros componentes, como o perfil do usuário.
        Factory::getApplication()->getLanguage()->load('com_centro', JPATH_ADMINISTRATOR . '/components/com_centro');
        $html = array_map(
            static fn (Opcao $opcao): object => HTMLHelper::_(
                'select.option',
                (string) $opcao->id,
                self::rotulo($opcao)
            ),
            $opcoes
        );

        return array_merge($this->opcoesFixas(), $html, $this->naoEstaNaLista($lista), $this->outro($lista));
    }

    /**
     * RN-179: com outro="true", o "Outro" que o site põe no fim da lista, para a validação "options" do envio
     * aceitar o valor.
     *
     * @return array<object>
     */
    private function outro(Lista $lista): array
    {
        if ((string) $this->element['outro'] !== 'true' || !$lista->aceitaOutro()) {
            return [];
        }

        return [HTMLHelper::_('select.option', RespostaOutro::VALOR, Text::_('COM_CENTRO_SITE_OUTRO'))];
    }

    /** @return array<object> */
    private function naoEstaNaLista(Lista $lista): array
    {
        if ((string) $this->element['naoestanalista'] !== 'true' || !$lista->aceitaNaoEstaNaLista()) {
            return [];
        }

        return [HTMLHelper::_(
            'select.option',
            (string) PedidoDeVisita::NAO_ESTA_NA_LISTA,
            Text::_('COM_CENTRO_NAO_ESTA_NA_LISTA')
        )];
    }

    /**
     * As opções escritas no XML do campo; sem nenhuma, uma linha vazia para não escolher pela pessoa.
     *
     * @return array<object>
     */
    private function opcoesFixas(): array
    {
        $fixas = parent::getOptions();
        if ($fixas !== [] || $this->multiple) {
            return $fixas;
        }

        return [HTMLHelper::_('select.option', '', Text::_('COM_CENTRO_SELECIONE'))];
    }

    /**
     * RN-03: as opções gravadas que ficaram inativas continuam na lista, para salvar sem perdê-las; no campo de
     * várias escolhas (centros de custo da unidade e do gestor), todas.
     *
     * @return list<Opcao>
     */
    private function opcoesGravadasInativas(Lista $lista): array
    {
        $repositorio = CentroComponent::instancia()->repositorioDeOpcoes();
        $gravadas = [];
        foreach (array_filter(array_map('intval', (array) $this->value)) as $id) {
            $opcao = $repositorio->opcao($id);
            if ($opcao !== null && !$opcao->ativa && $opcao->lista === $lista) {
                $gravadas[] = $opcao;
            }
        }

        return $gravadas;
    }

    private static function rotulo(Opcao $opcao): string
    {
        $rotulo = $opcao->complemento === null ? $opcao->nome : "{$opcao->nome} ({$opcao->complemento})";

        return $opcao->ativa ? $rotulo : Text::sprintf('COM_CENTRO_OPCAO_INATIVA_ROTULO', $rotulo);
    }
}
