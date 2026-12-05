<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Field;

use Firjan\Component\Centro\Administrator\Dominio\Formatos\Telefone;
use Joomla\CMS\Form\Field\TelephoneField;

\defined('_JEXEC') or die;

/** Telefone do perfil (RN-131), no formato de RN-136: a regra TelefoneRule confere, e o filtro grava formatado. */
final class TelefoneField extends TelephoneField
{
    /** @var string */
    protected $type = 'Telefone';

    /** Filtro do campo: o telefone brasileiro sai formatado; o que não é telefone fica como veio, para a regra recusar. */
    public static function formatar(mixed $valor): string
    {
        $texto = trim(is_scalar($valor) ? (string) $valor : '');

        return Telefone::deTexto($texto)?->formatado() ?? $texto;
    }
}
