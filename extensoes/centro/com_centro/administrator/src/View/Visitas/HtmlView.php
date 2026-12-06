<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Visitas\OrganizacoesDaVisita;
use Firjan\Component\Centro\Administrator\Model\VisitasModel;
use Firjan\Component\Centro\Administrator\Helper\OpcoesDaTela;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

/** Tela 9: visitas (RN-16 e 6.1, Administração). */
final class HtmlView extends BaseHtmlView
{
    /**
     * @var array{
     *     periodo: string, semana: string, sala: int, estado: string, origem: string, natureza: string, conflito: int,
     *     busca: string
     * }
     */
    public array $filtros;

    /** @var list<object> */
    public array $linhas = [];

    /** @var array<string, array<int, object>> RN-166: por dia de início (aaaa-mm-dd), as linhas pela posição na lista */
    public array $dias = [];

    /** @var array<int, object> o dia que o leiaute desenha */
    public array $dia = [];

    public DateTimeImmutable $segunda;

    public bool $naSemanaDeHoje = true;

    /** @var list<Opcao> */
    public array $salas = [];

    /** @var list<Opcao> */
    public array $motivos = [];

    public bool $podeGerir = false;

    public function display($tpl = null): void
    {
        $modelo = $this->getModel();
        if (!$modelo instanceof VisitasModel) {
            throw new \RuntimeException('Modelo de visitas ausente.');
        }
        $this->filtros = $modelo->filtros();
        $this->linhas = $modelo->linhas();
        $this->segunda = $modelo->segundaDaSemana($this->filtros['semana']);
        $this->naSemanaDeHoje = $this->segunda->format('Y-m-d') === $modelo->segundaDaSemana('')->format('Y-m-d');
        foreach ($this->linhas as $i => $linha) {
            $this->dias[substr((string) $linha->inicio_em, 0, 10)][$i] = $linha;
        }
        $opcoes = CentroComponent::instancia()->repositorioDeOpcoes();
        $this->salas = $opcoes->todas(Lista::Salas);
        $this->motivos = $opcoes->ativas(Lista::MotivosRecusaCancelamento);
        $this->podeGerir = Factory::getApplication()->getIdentity()?->authorise('centro.visitas.gerir', 'com_centro')
            ?? false;
        $this->montarBarra();
        parent::display($tpl);
    }

    /** Pedido do site que ninguém abriu ainda. */
    public static function ehNovo(object $linha): bool
    {
        return $linha->origem === 'site' && $linha->aberta_em === null;
    }

    /** RN-17: o evento aparece pelo nome; a visita, pelas organizações. */
    public static function titulo(object $linha): string
    {
        return $linha->natureza === 'evento'
            ? (string) $linha->evento_nome : OrganizacoesDaVisita::juntar($linha->organizacao);
    }

    /** RN-166: "Quinta, 03/12". */
    public static function tituloDoDia(string $data): string
    {
        $dia = new DateTimeImmutable($data);

        return Text::_('COM_CENTRO_DIA_DA_SEMANA_' . $dia->format('N')) . ', ' . $dia->format('d/m');
    }

    /**
     * RN-166: "4 visitas, 3 com conflito".
     *
     * @param array<int, object> $dia
     */
    public static function resumoDoDia(array $dia): string
    {
        $comConflito = \count(array_filter($dia, static fn (object $linha): bool => $linha->conflitos !== []));

        return Text::plural('COM_CENTRO_DIA_N_VISITAS', \count($dia))
            . ($comConflito > 0 ? ', ' . Text::sprintf('COM_CENTRO_DIA_N_CONFLITOS', $comConflito) : '');
    }

    /** RN-166: "09:00 a 11:00" ou, no evento de mais de um dia, "09:00, até 04/12 12:00". */
    public static function horario(object $linha): string
    {
        $inicio = new DateTimeImmutable((string) $linha->inicio_em);
        $fim = new DateTimeImmutable((string) $linha->fim_em);
        if ($inicio->format('Y-m-d') === $fim->format('Y-m-d')) {
            return Text::sprintf('COM_CENTRO_HORARIO_NO_DIA', $inicio->format('H:i'), $fim->format('H:i'));
        }

        return Text::sprintf('COM_CENTRO_HORARIO_ATE', $inicio->format('H:i'), $fim->format('d/m H:i'));
    }

    /** RN-166: "30/11 a 06/12". */
    public function semanaPorExtenso(): string
    {
        return Text::sprintf(
            'COM_CENTRO_SEMANA_DE_A',
            $this->segunda->format('d/m'),
            $this->segunda->modify('+6 days')->format('d/m')
        );
    }

    /** O endereço da lista na semana que começa na segunda dada; null volta à semana de hoje. */
    public function semanaEm(?DateTimeImmutable $segunda): string
    {
        return Route::_('index.php?option=com_centro&view=visitas&periodo=semana&semana='
            . ($segunda === null ? '' : $segunda->format('Y-m-d')));
    }

    private function montarBarra(): void
    {
        ToolbarHelper::title(Text::_('COM_CENTRO_VISITAS'));
        OpcoesDaTela::botao();
        if ($this->podeGerir) {
            $barra = Toolbar::getInstance();
            $barra->addNew('visita.add', 'COM_CENTRO_NOVA_VISITA');
            $barra->standardButton('publish', 'COM_CENTRO_APROVAR', 'visitas.aprovar')->listCheck(true);
            $barra->standardButton('unpublish', 'COM_CENTRO_RECUSAR', 'visitas.recusar')->listCheck(true);
            $barra->standardButton('cancel', 'COM_CENTRO_CANCELAR_VISITA', 'visitas.cancelar')->listCheck(true);
            $barra->delete('visitas.delete', 'JTOOLBAR_DELETE')->message('COM_CENTRO_CONFIRMA_EXCLUIR_VISITAS')
                ->listCheck(true);
        }
        if (Factory::getApplication()->getIdentity()?->authorise('core.admin', 'com_centro')) {
            ToolbarHelper::preferences('com_centro', 550, 875, 'JCONFIG_PERMISSIONS_LABEL');
        }
    }
}
