<?php

declare(strict_types=1);

namespace Firjan\Plugin\Fields\Centro\Extension;

use Firjan\Component\Centro\Administrator\Dominio\Formatos\Telefone;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Field\TelefoneField;
use Firjan\Component\Centro\Site\Helper\FormularioDoSite;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormHelper;
use Joomla\Component\Fields\Administrator\Plugin\FieldsPlugin;
use Joomla\Event\SubscriberInterface;

\defined('_JEXEC') or die;

/**
 * Expõe os campos do com_centro (listacentro, RN-03; unidade, RN-95; coordenação, RN-144; telefone, RN-131) como
 * campos personalizados.
 */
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
            $this->formatoAoDigitar($no);
        }

        if ($no !== null && $field->context === 'com_users.user') {
            $this->noPerfil($field, $no);
        }

        return $no;
    }

    /** PEN-010: no site, o telefone ganha o formato enquanto se digita, como nos formulários (RN-136). */
    private function formatoAoDigitar(\DOMElement $no): void
    {
        $aplicacao = $this->getApplication();
        if (!$aplicacao instanceof CMSWebApplicationInterface || !$aplicacao->isClient('site')) {
            return;
        }
        $documento = $aplicacao->getDocument();
        if ($documento instanceof HtmlDocument) {
            $no->setAttribute('data-formato', 'telefone');
            FormularioDoSite::usarFormatos($documento);
        }
    }

    /**
     * RN-145: a lista de cargos do perfil não oferece Coordenador nem Gerente. No site, para quem é gestor (o e-mail
     * da conta é o de uma ficha), cargo e coordenação vêm da ficha, só para leitura, e não são gravados.
     *
     * @param \stdClass $field
     */
    private function noPerfil($field, \DOMElement $no): void
    {
        if ($field->name === 'cargo') {
            $no->setAttribute('semgestores', 'true');
        }
        $usuario = $this->getApplication()?->getIdentity();
        $doPerfilDoSite = $this->getApplication()?->isClient('site') && $usuario !== null && !$usuario->guest;
        if (!$doPerfilDoSite || !in_array($field->name, ['cargo', 'coordenacao'], true)) {
            return;
        }
        $daConta = CentroComponent::instancia()->predio()->cargoDaConta()->executar((string) $usuario->email, null);
        if (!$daConta->ehGestor) {
            return;
        }
        $no->setAttribute('type', 'leituradogestor');
        $no->setAttribute('disabled', 'true');
        $no->setAttribute('texto', $field->name === 'cargo' ? (string) $daConta->cargo : $daConta->coordenacao);
        $no->setAttribute('description', $field->name === 'cargo' ? 'PLG_FIELDS_CENTRO_DA_FICHA_DO_GESTOR' : '');
    }
}
