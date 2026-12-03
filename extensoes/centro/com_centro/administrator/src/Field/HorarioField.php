<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Field;

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * Horário de 30 em 30 minutos, dentro do funcionamento das opções do site (RN-13). Um horário já gravado
 * fora da grade atual continua à vista, para a visita antiga não perder o valor.
 */
final class HorarioField extends ListField
{
    /** @var string */
    protected $type = 'Horario';

    /** @return array<object> */
    protected function getOptions(): array
    {
        $horarios = CentroComponent::instancia()->gradeDeHorarios()->opcoes();
        $gravado = substr((string) $this->value, 0, 5);
        if ($gravado !== '' && !in_array($gravado, $horarios, true)) {
            $horarios[] = $gravado;
            sort($horarios);
        }
        $opcoes = [HTMLHelper::_('select.option', '', Text::_('COM_CENTRO_SELECIONE'))];
        foreach ($horarios as $horario) {
            $opcoes[] = HTMLHelper::_('select.option', $horario, $horario);
        }

        return $opcoes;
    }
}
