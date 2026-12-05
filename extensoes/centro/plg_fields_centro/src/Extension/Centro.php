<?php

declare(strict_types=1);

namespace Firjan\Plugin\Fields\Centro\Extension;

use Firjan\Component\Centro\Administrator\Dominio\Formatos\Telefone;
use Firjan\Component\Centro\Administrator\Field\TelefoneField;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormHelper;
use Joomla\Component\Fields\Administrator\Plugin\FieldsPlugin;
use Joomla\Event\SubscriberInterface;

\defined('_JEXEC') or die;

/** Expõe os campos do com_centro (listacentro, RN-03; unidade, RN-95; telefone, RN-131) como campos personalizados. */
final class Centro extends FieldsPlugin implements SubscriberInterface
{
    /** @var bool */
    protected $autoloadLanguage = true;

    /**
     * @param \stdClass $field
     */
    public function onCustomFieldsPrepareDom($field, \DOMElement $parent, Form $form): ?\DOMElement
    {
        $no = parent::onCustomFieldsPrepareDom($field, $parent, $form);
        if ($no !== null) {
            FormHelper::addFieldPrefix('Firjan\Component\Centro\Administrator\Field');
        }
        // RN-131: o telefone do perfil é conferido e gravado no formato de RN-136.
        if ($no !== null && $field->type === 'telefone') {
            FormHelper::addRulePrefix('Firjan\Component\Centro\Administrator\Rule');
            $no->setAttribute('validate', 'telefone');
            $no->setAttribute('message', Telefone::MENSAGEM);
            $no->setAttribute('filter', TelefoneField::class . '::formatar');
        }

        return $no;
    }
}
