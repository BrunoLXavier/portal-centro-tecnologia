<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Model;

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\Table\Table;

\defined('_JEXEC') or die;

/** Formulário de um coordenador (tela 27, RN-42): nome, unidade, e-mail institucional e ramal. */
final class CoordenadorModel extends AdminModel
{
    /** @param array<string, mixed> $data */
    public function getForm($data = [], $loadData = true): Form
    {
        return $this->loadForm(
            'com_centro.coordenador',
            'coordenador',
            ['control' => 'jform', 'load_data' => $loadData]
        );
    }

    /** @param array<string, mixed> $options */
    public function getTable($name = 'Coordenador', $prefix = 'Administrator', $options = []): Table
    {
        return parent::getTable($name, $prefix, $options);
    }

    /** @return array<string> */
    protected function getReorderConditions($table): array
    {
        return ['unidade_id = ' . (int) $table->get('unidade_id')];
    }

    /** Coordenador novo entra no fim da sua unidade (chamado 55). */
    protected function prepareTable($table): void
    {
        if ((int) $table->get('id') === 0 && (int) $table->get('ordem') === 0) {
            $table->set('ordem', $table->getNextOrder('unidade_id = ' . (int) $table->get('unidade_id')));
        }
    }

    /** @return array<string, mixed> */
    protected function loadFormData(): array
    {
        $aplicacao = Factory::getApplication();
        $dados = $aplicacao instanceof CMSApplication
            ? $aplicacao->getUserState('com_centro.edit.coordenador.data', [])
            : [];

        return is_array($dados) && $dados !== [] ? $dados : (array) $this->getItem();
    }

    /** @param object $record */
    protected function canDelete($record): bool
    {
        return $this->podeGerir();
    }

    /** @param object $record */
    protected function canEditState($record): bool
    {
        return $this->podeGerir();
    }

    private function podeGerir(): bool
    {
        return Factory::getApplication()->getIdentity()?->authorise('centro.listas.gerir', 'com_centro') ?? false;
    }
}
