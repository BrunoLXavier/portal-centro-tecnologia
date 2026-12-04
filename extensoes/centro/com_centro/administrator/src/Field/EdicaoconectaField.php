<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Field;

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Noticias\EdicoesDaConecta;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * Edição da Conecta News de uma notícia, gravada pelo ID do artigo da edição e mostrada como "Janeiro de 2027".
 * No site, só as edições abertas; no painel, todas (RN-35). A edição já gravada continua à vista.
 */
final class EdicaoconectaField extends ListField
{
    /** @var string */
    protected $type = 'Edicaoconecta';

    /** @return array<object> */
    protected function getOptions(): array
    {
        $edicoes = CentroComponent::instancia()->edicoes();
        $lista = Factory::getApplication()->isClient('site') ? $edicoes->abertas() : $edicoes->todas();
        $gravada = (int) (is_array($this->value) ? reset($this->value) : $this->value);
        $ids = array_map(static fn (object $edicao): int => (int) $edicao->id, $lista);
        $atual = $gravada > 0 && !in_array($gravada, $ids, true) ? $edicoes->edicao($gravada) : null;
        if ($atual !== null) {
            $lista[] = $atual;
        }
        Factory::getApplication()->getLanguage()->load('com_centro', JPATH_ADMINISTRATOR . '/components/com_centro');

        return array_merge(
            [HTMLHelper::_('select.option', '', Text::_('COM_CENTRO_EDICAO_NENHUMA'))],
            array_map(
                static fn (object $edicao): object => HTMLHelper::_(
                    'select.option',
                    (string) $edicao->id,
                    EdicoesDaConecta::rotulo($edicao)
                ),
                $lista
            )
        );
    }
}
