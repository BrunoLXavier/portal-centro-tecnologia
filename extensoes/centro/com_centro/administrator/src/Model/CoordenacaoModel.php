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

/**
 * Uma coordenação (RN-140, RF-70): nome, unidade, gestores e centros de custo. Os gestores ficam em
 * #__centro_coordenacoes_gestores e os centros de custo nas ligações (ComCentrosDeCusto).
 */
final class CoordenacaoModel extends AdminModel
{
    use ComCentrosDeCusto {
        getItem as private itemComCentros;
        save as private salvarComCentros;
    }

    private const DONO = RepositorioDoPredio::COORDENACAO;

    /** @param array<string, mixed> $data */
    public function getForm($data = [], $loadData = true): Form
    {
        $opcoes = ['control' => 'jform', 'load_data' => $loadData];

        return $this->loadForm('com_centro.coordenacao', 'coordenacao', $opcoes);
    }

    /** @param int|null $pk */
    public function getItem($pk = null): object|false
    {
        $item = $this->itemComCentros($pk);
        if ($item !== false) {
            $id = (int) ($item->id ?? 0);
            $item->gestores = $id > 0 ? $this->gestoresDa($id) : [];
        }

        return $item;
    }

    /**
     * RN-140: só gestores da unidade escolhida.
     *
     * @param array<string, mixed> $data
     */
    public function save($data): bool
    {
        $gestores = array_values(array_unique(array_map('intval', is_array($data['gestores'] ?? null)
            ? $data['gestores'] : [])));
        $unidade = (int) ($data['unidade_id'] ?? 0);
        if ($gestores !== [] && $this->deOutraUnidade($gestores, $unidade)) {
            $this->setError(Text::_('COM_CENTRO_COORDENACAO_GESTOR_DE_OUTRA_UNIDADE'));

            return false;
        }
        if (!$this->salvarComCentros($data)) {
            return false;
        }
        $this->salvarGestores((int) $this->getState($this->getName() . '.id'), $gestores);

        return true;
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
        foreach ((array) $pks as $pk) {
            $this->apagarCentrosDeCusto((int) $pk);
            $this->salvarGestores((int) $pk, []);
        }

        return true;
    }

    /** @param array<string, mixed> $options */
    public function getTable($name = 'Coordenacao', $prefix = 'Administrator', $options = []): Table
    {
        return parent::getTable($name, $prefix, $options);
    }

    /** Coordenação nova entra no fim da sua unidade. */
    protected function prepareTable($table): void
    {
        if ((int) $table->get('id') === 0 && (int) $table->get('ordem') === 0) {
            $table->set('ordem', $table->getNextOrder('unidade_id <=> ' . (int) $table->get('unidade_id')));
        }
    }

    /** @return array<string, mixed> */
    protected function loadFormData(): array
    {
        $aplicacao = Factory::getApplication();
        $dados = $aplicacao instanceof CMSApplication
            ? $aplicacao->getUserState('com_centro.edit.coordenacao.data', [])
            : [];
        if (is_array($dados) && $dados !== []) {
            return $dados;
        }
        $item = (array) $this->getItem();
        $unidade = $aplicacao->getInput()->getInt('unidade_id');
        // RN-165: "Nova coordenação nesta unidade" já vem com a unidade.
        if (empty($item['id']) && $unidade > 0) {
            $item['unidade_id'] = $unidade;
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

    /** @return list<int> */
    private function gestoresDa(int $coordenacao): array
    {
        $banco = $this->getDatabase();
        $consulta = $banco->getQuery(true)
            ->select('coordenador_id')
            ->from($banco->quoteName(RepositorioDoPredioJoomla::GESTORES_DAS_COORDENACOES))
            ->where('coordenacao_id = :id')
            ->bind(':id', $coordenacao, ParameterType::INTEGER);

        return array_values(array_map('intval', $banco->setQuery($consulta)->loadColumn()));
    }

    /** @param list<int> $gestores */
    private function deOutraUnidade(array $gestores, int $unidade): bool
    {
        $banco = $this->getDatabase();
        $consulta = $banco->getQuery(true)
            ->select('COUNT(*)')
            ->from($banco->quoteName(RepositorioDoPredioJoomla::COORDENADORES))
            ->whereIn('id', $gestores)
            ->where('unidade_id <> :unidade')
            ->bind(':unidade', $unidade, ParameterType::INTEGER);

        return (int) $banco->setQuery($consulta)->loadResult() > 0;
    }

    /** @param list<int> $gestores */
    private function salvarGestores(int $coordenacao, array $gestores): void
    {
        $banco = $this->getDatabase();
        $banco->setQuery($banco->getQuery(true)
            ->delete($banco->quoteName(RepositorioDoPredioJoomla::GESTORES_DAS_COORDENACOES))
            ->where('coordenacao_id = :id')
            ->bind(':id', $coordenacao, ParameterType::INTEGER))->execute();
        foreach ($gestores as $gestor) {
            $linha = (object) ['coordenacao_id' => $coordenacao, 'coordenador_id' => $gestor];
            $banco->insertObject(RepositorioDoPredioJoomla::GESTORES_DAS_COORDENACOES, $linha);
        }
    }
}
