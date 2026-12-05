<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Rule;

use Firjan\Component\Centro\Administrator\Dominio\Formatos\Telefone;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormRule;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** RN-131: o telefone do perfil é opcional; preenchido, segue o formato de RN-136. */
final class TelefoneRule extends FormRule
{
    /**
     * @param mixed $value
     * @param ?string $group
     */
    public function test(
        \SimpleXMLElement $element,
        $value,
        $group = null,
        ?Registry $input = null,
        ?Form $form = null
    ): bool {
        $texto = trim(is_scalar($value) ? (string) $value : '');

        return $texto === '' || Telefone::deTexto($texto) !== null;
    }
}
