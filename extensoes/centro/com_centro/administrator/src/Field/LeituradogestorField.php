<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Field;

use Joomla\CMS\Form\FormField;

\defined('_JEXEC') or die;

/**
 * RN-145: no perfil de quem é gestor, cargo e coordenação aparecem só para leitura, com o texto da ficha dele. O
 * campo vai desligado: o Joomla não o envia e mantém o que estava gravado.
 */
final class LeituradogestorField extends FormField
{
    /** @var string */
    protected $type = 'Leituradogestor';

    protected function getInput(): string
    {
        return '<input type="text" class="form-control" id="' . $this->id . '" readonly disabled value="'
            . htmlspecialchars((string) $this->element['texto'], ENT_QUOTES, 'UTF-8') . '">';
    }
}
