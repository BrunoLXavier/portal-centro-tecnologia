<?php

declare(strict_types=1);

namespace Firjan\Plugin\Fields\Centro\Extension;

use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormHelper;
use Joomla\Component\Fields\Administrator\Plugin\FieldsPlugin;
use Joomla\Event\SubscriberInterface;

\defined('_JEXEC') or die;

/** Expõe o campo listacentro do com_centro como tipo de campo personalizado (RN-03). */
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

        return $no;
    }
}
