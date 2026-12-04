<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Field;

use Firjan\Component\Centro\Administrator\Aplicacao\Pedidos\Solicitante;
use Firjan\Component\Centro\Administrator\Infra\Predio\RepositorioDoPredioJoomla;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/**
 * Unidade solicitante: as unidades de "Quem está no prédio", na ordem do painel (RN-42, chamado 59). As
 * publicadas aparecem; a que o registro já guarda fica à vista mesmo despublicada.
 */
final class UnidadedopredioField extends ListField
{
    /** @var string */
    protected $type = 'Unidadedopredio';

    /** @return array<object> */
    protected function getOptions(): array
    {
        $banco = Factory::getContainer()->get(DatabaseInterface::class);
        $atual = (int) (is_array($this->value) ? reset($this->value) : $this->value);
        $consulta = $banco->getQuery(true)
            ->select(['id', 'nome'])
            ->from($banco->quoteName(RepositorioDoPredioJoomla::UNIDADES))
            ->where('(publicada = 1 OR id = ' . $atual . ')')
            ->order(['ordem ASC', 'id ASC']);
        $opcoes = array_map(
            static fn (object $unidade): object
                => HTMLHelper::_('select.option', (string) $unidade->id, $unidade->nome),
            $banco->setQuery($consulta)->loadObjectList()
        );
        Factory::getApplication()->getLanguage()->load('com_centro', JPATH_ADMINISTRATOR . '/components/com_centro');

        // RN-56: nos formulários do site, "Outra" fecha a lista e abre "Qual unidade?".
        if ((string) $this->element['outra'] === 'true') {
            $opcoes[] = HTMLHelper::_('select.option', Solicitante::OUTRA, Text::_('COM_CENTRO_UNIDADE_OUTRA'));
        }

        return array_merge([HTMLHelper::_('select.option', '', Text::_('COM_CENTRO_SELECIONE'))], $opcoes);
    }
}
