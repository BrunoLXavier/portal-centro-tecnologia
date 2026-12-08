<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Extension;

use Firjan\Component\Centro\Administrator\Aplicacao\Listas\ManterOpcao;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\RepositorioDeOpcoes;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\ParecidasDaSugestao;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\ResolverSugestao;
use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\EnviarNoticia;
use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\RepositorioDeNoticiasEnviadas;
use Firjan\Component\Centro\Administrator\Aplicacao\Predio\RepositorioDoPredio;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\AnexosDoPedido;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ConsultarAgendaCompleta;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ConsultarAgendaPublica;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ConsultarSalasOcupadas;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DispensarLembrete;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\LembretesDeContar;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\LimitadorDeEnvios;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\MarcarRealizadas;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\MudarEstadoDeVisitas;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\OpcoesDoPedido;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PedirEvento;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PedirVisita;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\RegistrarVisita;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\RegistroDeEnvios;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\RepositorioDeLembretes;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\RepositorioDeVisitas;
use Firjan\Component\Centro\Administrator\Dominio\Predio\Unidade;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\DetectorDeConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\GradeDeHorarios;
use Firjan\Component\Centro\Administrator\Infra\Noticias\EdicoesDaConecta;
use Firjan\Component\Centro\Administrator\Infra\Visitas\AnexosEmDisco;
use Firjan\Component\Centro\Administrator\Infra\Visitas\RepositorioDeLembretesJoomla;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Component\Router\RouterServiceInterface;
use Joomla\CMS\Component\Router\RouterServiceTrait;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use RuntimeException;

\defined('_JEXEC') or die;

/** Entrega os casos de uso já ligados aos adaptadores escolhidos no services/provider.php. */
final class CentroComponent extends MVCComponent implements RouterServiceInterface
{
    use RouterServiceTrait;

    private RepositorioDeOpcoes $repositorioDeOpcoes;
    private RepositorioDeVisitas $repositorioDeVisitas;
    private Relogio $relogio;
    private RegistroDeEnvios $registroDeEnvios;
    private EdicoesDaConecta $edicoes;
    private RepositorioDoPredio $predio;
    private RepositorioDeNoticiasEnviadas $noticiasEnviadas;

    /** Para quem está fora do componente, como o campo listacentro num formulário de outro componente. */
    public static function instancia(): self
    {
        $componente = Factory::getApplication()->bootComponent('com_centro');
        if (!$componente instanceof self) {
            throw new RuntimeException('O com_centro não está instalado.');
        }

        return $componente;
    }

    public function ligarRepositorioDeOpcoes(RepositorioDeOpcoes $repositorio): void
    {
        $this->repositorioDeOpcoes = $repositorio;
    }

    public function repositorioDeOpcoes(): RepositorioDeOpcoes
    {
        return $this->repositorioDeOpcoes;
    }

    public function manterOpcao(): ManterOpcao
    {
        return new ManterOpcao($this->repositorioDeOpcoes);
    }

    public function resolverSugestao(): ResolverSugestao
    {
        return new ResolverSugestao($this->repositorioDeOpcoes);
    }

    public function parecidasDaSugestao(): ParecidasDaSugestao
    {
        return new ParecidasDaSugestao($this->repositorioDeOpcoes);
    }

    public function ligarVisitas(RepositorioDeVisitas $repositorio, Relogio $relogio): void
    {
        $this->repositorioDeVisitas = $repositorio;
        $this->relogio = $relogio;
    }

    public function repositorioDeVisitas(): RepositorioDeVisitas
    {
        return $this->repositorioDeVisitas;
    }

    public function relogio(): Relogio
    {
        return $this->relogio;
    }

    /** Lida a cada uso, porque a administração muda o horário nas opções do site (RF-02). */
    public function gradeDeHorarios(): GradeDeHorarios
    {
        $opcoes = ComponentHelper::getParams('com_centro');
        $dias = $opcoes->get('dias_com_visitas', [1, 2, 3, 4, 5]);

        return new GradeDeHorarios(
            (string) $opcoes->get('abertura', '08:00'),
            (string) $opcoes->get('fechamento', '18:00'),
            array_values(array_map('intval', is_array($dias) ? $dias : explode(',', (string) $dias))),
            max(5, (int) $opcoes->get('intervalo_minutos', GradeDeHorarios::PASSO_PADRAO))
        );
    }

    public function registrarVisita(): RegistrarVisita
    {
        return new RegistrarVisita($this->repositorioDeVisitas, $this->gradeDeHorarios(), new DetectorDeConflito());
    }

    public function ligarNoticiasEnviadas(RepositorioDeNoticiasEnviadas $repositorio): void
    {
        $this->noticiasEnviadas = $repositorio;
    }

    /** Tela 7: qualquer pessoa envia notícia (RN-30); o limite é o mesmo do pedido de visita (RN-38). */
    public function enviarNoticia(): EnviarNoticia
    {
        $configuracao = $this->formularios()->consultar();

        return new EnviarNoticia(
            $this->noticiasEnviadas,
            $this->limitadorDeEnvios(),
            $this->relogio,
            $configuracao,
            ComposicaoDosOutros::respostas()
        );
    }

    public function ligarPredio(RepositorioDoPredio $predio): void
    {
        $this->predio = $predio;
    }

    /** @return list<Unidade> as unidades publicadas, também a lista "Unidade solicitante" (chamado 59) */
    public function unidadesDoPredio(): array
    {
        return $this->predio->unidadesPublicadas();
    }

    /** Contatos e cargo da conta (RN-143, RN-145). */
    public function predio(): ComposicaoDoPredio
    {
        return new ComposicaoDoPredio($this->predio);
    }

    public function ligarEdicoes(EdicoesDaConecta $edicoes): void
    {
        $this->edicoes = $edicoes;
    }

    /** Edições da Conecta News, para as telas do site, os campos e o painel (tarefa 10). */
    public function edicoes(): EdicoesDaConecta
    {
        return $this->edicoes;
    }

    public function ligarRegistroDeEnvios(RegistroDeEnvios $registro): void
    {
        $this->registroDeEnvios = $registro;
    }

    /** Limite e intervalo lidos a cada uso, como a grade (tela 22, RF-02). */
    public function pedirVisita(): PedirVisita
    {
        return new PedirVisita(
            $this->repositorioDeVisitas,
            $this->limitadorDeEnvios(),
            $this->relogio,
            $this->opcoesDoPedido(),
            ComposicaoDosAvisos::administracao($this->repositorioDeVisitas),
            ComposicaoDosOutros::respostas()
        );
    }

    /** RN-27, RN-49: como o pedido de visita, mais o depósito dos documentos fora da pasta pública. */
    public function pedirEvento(): PedirEvento
    {
        return new PedirEvento(
            $this->repositorioDeVisitas,
            $this->limitadorDeEnvios(),
            $this->relogio,
            $this->opcoesDoPedido(),
            ComposicaoDosAvisos::administracao($this->repositorioDeVisitas),
            $this->anexosDoPedido(),
            ComposicaoDosOutros::respostas()
        );
    }

    public function anexosDoPedido(): AnexosDoPedido
    {
        return new AnexosEmDisco(Factory::getContainer()->get(DatabaseInterface::class));
    }

    /** Grade, alimentações que pedem dados contábeis e centros de custo, lidos a cada uso (RF-02, RN-28, RN-137). */
    public function opcoesDoPedido(): OpcoesDoPedido
    {
        $configuracao = $this->formularios()->consultar();

        return ComposicaoDoPedido::opcoes(
            $this->gradeDeHorarios(),
            $this->repositorioDeOpcoes(),
            $configuracao,
            $this->predio
        );
    }

    /** Formulários, fase 2: pedido, painel e acompanhamento da manutenção (RN-57 a RN-63). */
    public function manutencao(): ComposicaoDaManutencao
    {
        return new ComposicaoDaManutencao(
            Factory::getContainer()->get(DatabaseInterface::class),
            $this->limitadorDeEnvios(),
            $this->relogio
        );
    }

    /** Formulários, fase 3: pedido, painel e acompanhamento do acesso ao Parque (RN-85 a RN-93). */
    public function acesso(): ComposicaoDoAcesso
    {
        return new ComposicaoDoAcesso(
            Factory::getContainer()->get(DatabaseInterface::class),
            $this->limitadorDeEnvios(),
            $this->relogio
        );
    }

    /** Formulários, fase 4: visitantes dos pedidos e lista da recepção (RN-98 a RN-104). */
    public function contas(): ComposicaoDasContas
    {
        return new ComposicaoDasContas(Factory::getContainer()->get(DatabaseInterface::class));
    }

    public function visitantes(): ComposicaoDosVisitantes
    {
        return new ComposicaoDosVisitantes(Factory::getContainer()->get(DatabaseInterface::class), $this->relogio);
    }

    /** Formulários, fase 5: pedido administrativo (RN-105 a RN-113). */
    public function administrativo(): ComposicaoDoAdministrativo
    {
        $banco = Factory::getContainer()->get(DatabaseInterface::class);
        $opcoes = $this->repositorioDeOpcoes();

        return new ComposicaoDoAdministrativo($banco, $this->limitadorDeEnvios(), $this->relogio, $opcoes);
    }

    /** Configuração dos formulários pelo painel (ADR 0008, RN-114 a RN-120). */
    public function formularios(): ComposicaoDosFormularios
    {
        return new ComposicaoDosFormularios(Factory::getContainer()->get(DatabaseInterface::class));
    }

    /** Modelos de documentos e PDF gerado no site (RN-152 a RN-160, ADR 0011). */
    public function modelos(): ComposicaoDosModelos
    {
        return new ComposicaoDosModelos(Factory::getContainer()->get(DatabaseInterface::class));
    }

    public function painel(): ComposicaoDoPainel
    {
        return new ComposicaoDoPainel(
            Factory::getContainer()->get(DatabaseInterface::class),
            $this->repositorioDeVisitas,
            $this->relogio
        );
    }

    /** RN-23: lido a cada uso, porque a administração muda o limite nas opções do site. */
    private function limitadorDeEnvios(): LimitadorDeEnvios
    {
        $opcoes = ComponentHelper::getParams('com_centro');

        return new LimitadorDeEnvios(
            $this->registroDeEnvios,
            max(1, (int) $opcoes->get('limite_envios', 10)),
            max(1, (int) $opcoes->get('limite_intervalo_min', 10))
        );
    }

    public function lembretesDeContar(): LembretesDeContar
    {
        return new LembretesDeContar($this->repositorioDeLembretes());
    }

    public function dispensarLembrete(): DispensarLembrete
    {
        return new DispensarLembrete($this->repositorioDeLembretes(), $this->relogio);
    }

    private function repositorioDeLembretes(): RepositorioDeLembretes
    {
        return new RepositorioDeLembretesJoomla(Factory::getContainer()->get(DatabaseInterface::class));
    }

    public function consultarSalasOcupadas(): ConsultarSalasOcupadas
    {
        return new ConsultarSalasOcupadas($this->repositorioDeVisitas);
    }

    public function mudarEstadoDeVisitas(): MudarEstadoDeVisitas
    {
        return new MudarEstadoDeVisitas($this->repositorioDeVisitas, $this->modelos()->apagarValores());
    }

    /** Dia e hora em que a semana seguinte entra na agenda, lidos a cada uso (tela 22, RN-20). */
    /** RN-94 (achado 89): a agenda completa, semana ou mês, com filtros. */
    public function consultarAgendaCompleta(): ConsultarAgendaCompleta
    {
        return new ConsultarAgendaCompleta($this->repositorioDeVisitas, $this->relogio);
    }

    public function consultarAgendaPublica(): ConsultarAgendaPublica
    {
        $opcoes = ComponentHelper::getParams('com_centro');

        return new ConsultarAgendaPublica(
            $this->repositorioDeVisitas,
            $this->relogio,
            (int) $opcoes->get('semana_seguinte_dia', 5),
            (string) $opcoes->get('semana_seguinte_hora', '12:00')
        );
    }

    public function marcarRealizadas(): MarcarRealizadas
    {
        return new MarcarRealizadas($this->repositorioDeVisitas, $this->modelos()->apagarValores());
    }
}
