<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Model;

use Firjan\Component\Centro\Administrator\Aplicacao\Predio\RepositorioDoPredio;
use Firjan\Component\Centro\Administrator\Infra\Predio\RepositorioDoPredioJoomla;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\Table\Table;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** Formulário de uma unidade do prédio (tela 27, RN-42). Unidade com coordenadores não é excluída. */
final class UnidadeModel extends AdminModel
{
    use ComCentrosDeCusto;

    private const DONO = RepositorioDoPredio::UNIDADE;

    /** @param array<string, mixed> $data */
    public function getForm($data = [], $loadData = true): Form
    {
        return $this->loadForm('com_centro.unidade', 'unidade', ['control' => 'jform', 'load_data' => $loadData]);
    }

    /**
     * @param array<int|string> $pks
     * @param-out array<mixed> $pks
     */
    public function delete(&$pks): bool
    {
        foreach ((array) $pks as $i => $pk) {
            if ($this->coordenadores((int) $pk) > 0) {
                unset($pks[$i]);
                Factory::getApplication()->enqueueMessage(Text::_('COM_CENTRO_UNIDADE_COM_COORDENADORES'), 'warning');
            }
        }

        if ($pks === [] || !parent::delete($pks)) {
            return false;
        }
        foreach ((array) $pks as $pk) {
            $this->apagarCentrosDeCusto((int) $pk);
            $this->soltarCoordenacoes((int) $pk);
        }

        return true;
    }

    /** RN-140: as coordenações da unidade apagada ficam sem unidade, em destaque na tela de coordenações. */
    private function soltarCoordenacoes(int $unidade): void
    {
        $banco = $this->getDatabase();
        $banco->setQuery($banco->getQuery(true)
            ->update($banco->quoteName(RepositorioDoPredioJoomla::COORDENACOES))
            ->set('unidade_id = NULL')
            ->where('unidade_id = :unidade')
            ->bind(':unidade', $unidade, ParameterType::INTEGER))->execute();
    }

    /** @param array<string, mixed> $options */
    public function getTable($name = 'Unidade', $prefix = 'Administrator', $options = []): Table
    {
        return parent::getTable($name, $prefix, $options);
    }

    /** Unidade nova entra no fim da lista, e não antes das outras com ordem zero (chamado 55). */
    protected function prepareTable($table): void
    {
        if ((int) $table->get('id') === 0 && (int) $table->get('ordem') === 0) {
            $table->set('ordem', $table->getNextOrder());
        }
    }

    /** @return array<string, mixed> */
    protected function loadFormData(): array
    {
        $aplicacao = Factory::getApplication();
        $dados = $aplicacao instanceof CMSApplication
            ? $aplicacao->getUserState('com_centro.edit.unidade.data', [])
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

    private function coordenadores(int $unidade): int
    {
        $banco = $this->getDatabase();
        $consulta = $banco->getQuery(true)
            ->select('COUNT(*)')
            ->from($banco->quoteName(RepositorioDoPredioJoomla::COORDENADORES))
            ->where('unidade_id = :unidade')
            ->bind(':unidade', $unidade, ParameterType::INTEGER);

        return (int) $banco->setQuery($consulta)->loadResult();
    }
}
