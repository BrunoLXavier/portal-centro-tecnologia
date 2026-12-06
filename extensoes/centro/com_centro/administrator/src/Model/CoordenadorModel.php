<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Model;

use Firjan\Component\Centro\Administrator\Infra\Predio\RepositorioDoPredioJoomla;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\Table\Table;
use Joomla\Database\ParameterType;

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

    /**
     * @param array<int|string> $pks
     * @param-out array<mixed> $pks
     */
    public function delete(&$pks): bool
    {
        if (!parent::delete($pks)) {
            return false;
        }
        // O gestor apagado sai também das coordenações (RN-140).
        $banco = $this->getDatabase();
        foreach ((array) $pks as $pk) {
            $id = (int) $pk;
            $banco->setQuery($banco->getQuery(true)
                ->delete($banco->quoteName(RepositorioDoPredioJoomla::GESTORES_DAS_COORDENACOES))
                ->where('coordenador_id = :id')
                ->bind(':id', $id, ParameterType::INTEGER))->execute();
        }

        return true;
    }

    /**
     * O gestor novo criado dentro de uma coordenação ("Novo gestor aqui") entra nela, se for da mesma unidade
     * (RN-140, RN-165).
     *
     * @param array<string, mixed> $data
     */
    public function save($data): bool
    {
        $novo = (int) ($data['id'] ?? 0) === 0;
        if (!parent::save($data)) {
            return false;
        }
        $coordenacao = (int) ($data['coordenacao_id'] ?? 0);
        if ($novo && $coordenacao > 0) {
            $this->entrarNaCoordenacao((int) $this->getState($this->getName() . '.id'), $coordenacao);
        }

        return true;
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
        if (is_array($dados) && $dados !== []) {
            return $dados;
        }
        $item = (array) $this->getItem();
        // RN-165: "Novo gestor da unidade" e "Novo gestor aqui" já vêm com a unidade e a coordenação.
        if (empty($item['id'])) {
            $entrada = $aplicacao->getInput();
            $item['unidade_id'] = $entrada->getInt('unidade_id') ?: ($item['unidade_id'] ?? null);
            $item['coordenacao_id'] = $entrada->getInt('coordenacao_id');
        }

        return $item;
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

    private function entrarNaCoordenacao(int $gestor, int $coordenacao): void
    {
        $banco = $this->getDatabase();
        $mesmaUnidade = $banco->getQuery(true)
            ->select('COUNT(*)')
            ->from($banco->quoteName(RepositorioDoPredioJoomla::COORDENACOES, 'k'))
            ->join(
                'INNER',
                $banco->quoteName(RepositorioDoPredioJoomla::COORDENADORES, 'd'),
                'd.unidade_id = k.unidade_id'
            )
            ->where(['k.id = :coordenacao', 'd.id = :gestor'])
            ->bind(':coordenacao', $coordenacao, ParameterType::INTEGER)
            ->bind(':gestor', $gestor, ParameterType::INTEGER);
        if ((int) $banco->setQuery($mesmaUnidade)->loadResult() === 0) {
            return;
        }
        $ligacao = (object) ['coordenacao_id' => $coordenacao, 'coordenador_id' => $gestor];
        $banco->insertObject(RepositorioDoPredioJoomla::GESTORES_DAS_COORDENACOES, $ligacao);
    }
}
