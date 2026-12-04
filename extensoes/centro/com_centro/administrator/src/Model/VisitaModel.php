<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Model;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DadosDaVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\DetectorDeConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EscopoDoConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Visitas\OrganizacoesDaVisita;
use Firjan\Component\Centro\Administrator\Infra\Visitas\RepositorioDeVisitasJoomla;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\Table\Table;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** Tela 10: gravar passa pelo caso de uso RegistrarVisita, que avisa o conflito antes de gravar (RN-16). */
final class VisitaModel extends AdminModel
{
    /** Marca que o último salvar parou num conflito, para a tela oferecer "Salvar mesmo assim". */
    public const ESTADO_CONFLITO = 'com_centro.edit.visita.conflito';

    /** @param array<string, mixed> $data */
    public function getForm($data = [], $loadData = true): Form
    {
        return $this->loadForm('com_centro.visita', 'visita', ['control' => 'jform', 'load_data' => $loadData]);
    }

    /** @param array<string, mixed> $data */
    public function save($data): bool
    {
        $aplicacao = Factory::getApplication();
        $dados = new DadosDaVisita(['registrado_por' => $aplicacao->getIdentity()?->id] + self::comPeriodo($data));
        $resultado = CentroComponent::instancia()->registrarVisita()
            ->executar($dados, (int) ($data['salvar_mesmo_assim'] ?? 0) === 1);
        $this->lembrarConflito($resultado->esperaConfirmacao());
        if (!$resultado->foiSalvo()) {
            $this->setError($resultado->esperaConfirmacao()
                ? Text::_('COM_CENTRO_CONFLITO_CONFIRME')
                : implode(' ', $resultado->erros));

            return false;
        }
        $this->setState($this->getName() . '.id', $resultado->id);
        $this->setState($this->getName() . '.new', $dados->id === null);

        return true;
    }

    /**
     * O formulário do painel ainda pede data e horas de um dia só (tarefa 5 da fase 1).
     *
     * @param array<string, mixed> $dados
     * @return array<string, mixed>
     */
    private static function comPeriodo(array $dados): array
    {
        $data = (string) ($dados['data'] ?? '');

        return [
            'inicio_em' => $data . ' ' . (string) ($dados['inicio'] ?? ''),
            'fim_em' => $data . ' ' . (string) ($dados['fim'] ?? ''),
        ] + $dados;
    }

    /**
     * As visitas que ocupam a mesma sala no horário do formulário, com os nomes para o aviso.
     *
     * @param array<string, mixed> $dados
     * @return list<object>
     */
    public function conflitos(array $dados): array
    {
        $alvo = self::visitaDoFormulario(new DadosDaVisita(self::comPeriodo($dados)));
        if ($alvo === null) {
            return [];
        }
        $outras = (new DetectorDeConflito())->conflitos(
            $alvo,
            CentroComponent::instancia()->repositorioDeVisitas()->sobrepostas($alvo->intervalo),
            EscopoDoConflito::SolicitadasEAprovadas
        );

        $ids = array_map(static fn (Visita $visita): int => (int) $visita->id, $outras);

        return array_values((new VisitasModel())->porIds($ids));
    }

    /** Abrir o pedido tira o destaque de novo da lista (6.1, Administração). */
    public function marcarAberta(int $id): void
    {
        $banco = $this->getDatabase();
        $agora = (new DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s');
        $consulta = $banco->getQuery(true)
            ->update($banco->quoteName(RepositorioDeVisitasJoomla::TABELA))
            ->set('aberta_em = :agora')
            ->where('id = :id')
            ->where('aberta_em IS NULL')
            ->bind(':agora', $agora)
            ->bind(':id', $id, ParameterType::INTEGER);
        $banco->setQuery($consulta)->execute();
    }

    /** @return array<string, mixed> */
    protected function loadFormData(): array
    {
        $aplicacao = Factory::getApplication();
        $dados = $aplicacao instanceof CMSApplication
            ? $aplicacao->getUserState('com_centro.edit.visita.data', [])
            : [];
        if (!is_array($dados) || $dados === []) {
            $dados = (array) $this->getItem();
            if (!empty($dados['id'])) {
                $dados = (new OrganizacoesDaVisita($this->getDatabase()))->daVisita((int) $dados['id']) + $dados;
            }
        }
        // O formulário ainda pede data e horas de um dia só (tarefa 5 da fase 1); a grade usa HH:MM.
        if (!empty($dados['inicio_em']) && !empty($dados['fim_em'])) {
            $dados['data'] = substr((string) $dados['inicio_em'], 0, 10);
            $dados['inicio'] = substr((string) $dados['inicio_em'], 11, 5);
            $dados['fim'] = substr((string) $dados['fim_em'], 11, 5);
        }
        if (empty($dados['id']) && empty($dados['data'])) {
            $dados['data'] = CentroComponent::instancia()->relogio()->agora()->format('Y-m-d');
        }
        $dados['salvar_mesmo_assim'] = 0;

        return $dados;
    }

    private static function visitaDoFormulario(DadosDaVisita $dados): ?Visita
    {
        [$inicio, $fim] = $dados->instantes() ?? [null, null];
        if ($inicio === null || $fim === null || $fim <= $inicio) {
            return null;
        }

        return new Visita($dados->id, new Intervalo($inicio, $fim), $dados->salaId, $dados->estado);
    }

    private function lembrarConflito(bool $esperaConfirmacao): void
    {
        $aplicacao = Factory::getApplication();
        if ($aplicacao instanceof CMSApplication) {
            $aplicacao->setUserState(self::ESTADO_CONFLITO, $esperaConfirmacao);
        }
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
        return Factory::getApplication()->getIdentity()?->authorise('centro.visitas.gerir', 'com_centro') ?? false;
    }

    /** @param array<string, mixed> $options */
    public function getTable($name = 'Visita', $prefix = 'Administrator', $options = []): Table
    {
        return parent::getTable($name, $prefix, $options);
    }
}
