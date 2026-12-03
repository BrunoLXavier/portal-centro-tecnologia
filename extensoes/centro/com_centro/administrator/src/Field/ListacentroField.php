<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Field;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * Seleção de uma lista de opções: <field type="listacentro" lista="Salas"/>. Mostra as ativas e,
 * no registro que já guarda uma opção desativada, mantém essa opção à vista (RN-03).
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
        $gravada = $this->opcaoGravadaInativa($lista);
        if ($gravada !== null) {
            $opcoes[] = $gravada;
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

        return array_merge($this->opcoesFixas(), $html);
    }

    /**
     * As opções escritas no XML do campo; sem nenhuma, uma linha vazia para não escolher pela pessoa.
     *
     * @return array<object>
     */
    private function opcoesFixas(): array
    {
        $fixas = parent::getOptions();

        return $fixas !== [] ? $fixas : [HTMLHelper::_('select.option', '', Text::_('COM_CENTRO_SELECIONE'))];
    }

    private function opcaoGravadaInativa(Lista $lista): ?Opcao
    {
        $id = (int) (is_array($this->value) ? reset($this->value) : $this->value);
        if ($id === 0) {
            return null;
        }
        $opcao = CentroComponent::instancia()->repositorioDeOpcoes()->opcao($id);

        return $opcao !== null && !$opcao->ativa && $opcao->lista === $lista ? $opcao : null;
    }

    private static function rotulo(Opcao $opcao): string
    {
        $rotulo = $opcao->complemento === null ? $opcao->nome : "{$opcao->nome} ({$opcao->complemento})";

        return $opcao->ativa ? $rotulo : Text::sprintf('COM_CENTRO_OPCAO_INATIVA_ROTULO', $rotulo);
    }
}
