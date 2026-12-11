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
use Firjan\Component\Centro\Administrator\Infra\Visitas\DiasDaVisita;
use Firjan\Component\Centro\Administrator\Infra\Visitas\EscolhasDaVisita;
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

    /**
     * RN-167: na visita (não no evento), o tipo de solicitação é obrigatório no painel. Fica aqui, e não no XML,
     * porque o campo só aparece na visita e o filtro de inteiro troca o vazio por 0, que passaria no "required".
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>|false
     */
    public function validate($form, $data, $group = null): array|false
    {
        $validos = parent::validate($form, $data, $group);
        $visita = $validos !== false && ($validos['natureza'] ?? 'visita') === 'visita';
        if ($visita && (int) ($validos['tipo_solicitacao_id'] ?? 0) === 0) {
            $this->setError(Text::_('COM_CENTRO_VISITA_TIPO_OBRIGATORIO'));

            return false;
        }

        return $validos;
    }

    /** @param array<string, mixed> $data */
    public function save($data): bool
    {
        $aplicacao = Factory::getApplication();
        $dados = new DadosDaVisita(['registrado_por' => $aplicacao->getIdentity()?->id] + $data);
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
     * As visitas que ocupam a mesma sala no horário do formulário, com os nomes para o aviso.
     *
     * @param array<string, mixed> $dados
     * @return list<object>
     */
    public function conflitos(array $dados): array
    {
        $alvo = self::visitaDoFormulario(new DadosDaVisita($dados));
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
                $id = (int) $dados['id'];
                $dados = (new OrganizacoesDaVisita($this->getDatabase()))->daVisita($id)
                    + (new DiasDaVisita($this->getDatabase()))->daVisita($id)
                    + (new EscolhasDaVisita($this->getDatabase()))->daVisita($id) + $dados;
            }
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

        $intervalo = new Intervalo($inicio, $fim);

        return new Visita($dados->id, $intervalo, $dados->salaId, $dados->estado, $dados->intervalos());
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
