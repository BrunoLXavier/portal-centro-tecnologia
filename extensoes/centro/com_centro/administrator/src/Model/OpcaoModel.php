<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Model;

use DomainException;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Listas\DetalhesDaAlimentacao;
use Firjan\Component\Centro\Administrator\Infra\Listas\DetalhesDaSala;
use Firjan\Component\Centro\Administrator\Infra\Listas\DetalhesDoAcesso;
use InvalidArgumentException;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\Table\Table;

\defined('_JEXEC') or die;

/** Formulário de uma opção; gravar e excluir passam pelo caso de uso ManterOpcao (RN-02). */
final class OpcaoModel extends AdminModel
{
    /** @param array<string, mixed> $data */
    public function getForm($data = [], $loadData = true): Form
    {
        return $this->loadForm('com_centro.opcao', 'opcao', ['control' => 'jform', 'load_data' => $loadData]);
    }

    /** @param array<string, mixed> $data */
    public function save($data): bool
    {
        $novo = (int) ($data['id'] ?? 0) === 0;
        try {
            $id = CentroComponent::instancia()->manterOpcao()->salvar(new Opcao(
                $novo ? null : (int) $data['id'],
                Lista::from((string) $data['lista']),
                (string) $data['nome'],
                isset($data['complemento']) ? (string) $data['complemento'] : null,
                (int) ($data['ordem'] ?? 0),
                (bool) ($data['ativa'] ?? true),
            ));
        } catch (InvalidArgumentException | \ValueError $erro) {
            $this->setError($erro->getMessage());

            return false;
        }
        $this->gravarDetalhes($id, $data);
        $this->setState($this->getName() . '.id', $id);
        $this->setState($this->getName() . '.new', $novo);

        return true;
    }

    /**
     * Os campos que só uma lista tem: a ficha da sala (RN-47), os dados contábeis da alimentação (RN-28) e as marcas
     * das listas do acesso (RN-88).
     *
     * @param array<string, mixed> $data
     */
    private function gravarDetalhes(int $id, array $data): void
    {
        $lista = $data['lista'] ?? '';
        if ($lista === Lista::Salas->value) {
            $this->gravarDetalhesDaSala($id, $data);
        } elseif ($lista === Lista::Alimentacao->value) {
            (new DetalhesDaAlimentacao($this->getDatabase()))->gravar($id, (bool) ($data['pede_contabeis'] ?? false));
        } elseif (DetalhesDoAcesso::temDetalhes($lista)) {
            (new DetalhesDoAcesso($this->getDatabase()))->gravar(
                $id,
                (bool) ($data['pede_biosseguranca'] ?? false),
                (bool) ($data['ja_tem_acesso'] ?? false)
            );
        }
    }

    /**
     * Área, lugares e endereço da sala (RN-47); vazio vira nulo.
     *
     * @param array<string, mixed> $data
     */
    private function gravarDetalhesDaSala(int $id, array $data): void
    {
        $numero = static fn (string $campo): ?int => ($data[$campo] ?? '') === '' ? null : (int) $data[$campo];
        (new DetalhesDaSala($this->getDatabase()))->gravar(
            $id,
            $numero('area_m2'),
            $numero('lugares'),
            (string) ($data['endereco'] ?? ''),
        );
    }

    /** @param array<int|string> $pks */
    public function delete(&$pks): bool
    {
        $manter = CentroComponent::instancia()->manterOpcao();
        foreach ((array) $pks as $i => $pk) {
            try {
                $manter->excluir((int) $pk);
            } catch (DomainException $erro) {
                unset($pks[$i]);
                Factory::getApplication()->enqueueMessage($erro->getMessage(), 'warning');
            }
        }

        return $pks !== [];
    }

    /** @return array<string> */
    protected function getReorderConditions($table): array
    {
        return ['lista = ' . $this->getDatabase()->quote((string) $table->get('lista'))];
    }

    /** @return array<string, mixed> */
    protected function loadFormData(): array
    {
        $aplicacao = Factory::getApplication();
        $dados = $aplicacao instanceof CMSApplication ? $aplicacao->getUserState('com_centro.edit.opcao.data', []) : [];
        if (is_array($dados) && $dados !== []) {
            return $dados;
        }
        $item = (array) $this->getItem();
        if (empty($item['id'])) {
            // Opção nova nasce na lista que a pessoa estava vendo.
            $item['lista'] = (new OpcoesModel())->lista()->value;
            $item['ativa'] = 1;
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

    /** @param array<string, mixed> $options */
    public function getTable($name = 'Opcao', $prefix = 'Administrator', $options = []): Table
    {
        return parent::getTable($name, $prefix, $options);
    }
}
