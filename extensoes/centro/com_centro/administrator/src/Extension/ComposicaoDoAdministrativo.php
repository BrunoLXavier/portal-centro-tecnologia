<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Extension;

use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\ApagarSensiveisVencidos;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\ConsultarMeusAdministrativos;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\DadosDeViagemDaConta;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\DocumentosQueFaltam;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\EnviarOQueFalta;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\GuardaDoAdministrativo;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\MudarEstadoDoAdministrativo;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\PedirAdministrativo;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\TextosDosTipos;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\RepositorioDeOpcoes;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\LimitadorDeEnvios;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos\AberturaDeSc;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos\Armazem;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos\CadastroDeProduto;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos\CompraDireta;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos\Correios;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos\Malote;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos\Pagamentos;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos\PrestacaoDeContas;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos\Viagens;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\RegistroDeCaminhos;
use Firjan\Component\Centro\Administrator\Infra\Administrativo\AnexosDoAdministrativoEmDisco;
use Firjan\Component\Centro\Administrator\Infra\Administrativo\DadosDeViagemJoomla;
use Firjan\Component\Centro\Administrator\Infra\Administrativo\RepositorioDeAdministrativosJoomla;
use Firjan\Component\Centro\Administrator\Infra\Administrativo\TextosDosTiposJoomla;
use Firjan\Component\Centro\Administrator\Infra\Cifra\CifraSodium;
use Firjan\Component\Centro\Administrator\Infra\Predio\RepositorioDoPredioJoomla;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/**
 * Os casos de uso do pedido administrativo (formulários, fase 5), ligados aos adaptadores; sai de CentroComponent.
 * Os caminhos registrados aqui são os tipos que o site já atende (RN-107).
 */
final class ComposicaoDoAdministrativo
{
    public function __construct(
        private readonly DatabaseInterface $banco,
        private readonly LimitadorDeEnvios $limitador,
        private readonly Relogio $relogio,
        private readonly RepositorioDeOpcoes $opcoes,
    ) {
    }

    public function pedir(): PedirAdministrativo
    {
        return new PedirAdministrativo(
            $this->guarda(),
            $this->limitador,
            $this->relogio,
            ComposicaoDosAvisos::financeiro(),
            (new ComposicaoDosFormularios($this->banco))->consultar(),
            ComposicaoDosOutros::respostas()
        );
    }

    public function meus(): ConsultarMeusAdministrativos
    {
        return new ConsultarMeusAdministrativos(new RepositorioDeAdministrativosJoomla($this->banco));
    }

    public function enviarOQueFalta(): EnviarOQueFalta
    {
        return new EnviarOQueFalta($this->guarda(), $this->relogio, ComposicaoDosAvisos::financeiro());
    }

    public function documentosQueFaltam(): DocumentosQueFaltam
    {
        return new DocumentosQueFaltam($this->guarda(), (new ComposicaoDosFormularios($this->banco))->consultar());
    }

    public function dadosDeViagem(): DadosDeViagemDaConta
    {
        return new DadosDeViagemDaConta(new DadosDeViagemJoomla($this->banco), new CifraSodium(), $this->relogio);
    }

    public function apagarSensiveis(): ApagarSensiveisVencidos
    {
        return new ApagarSensiveisVencidos(new RepositorioDeAdministrativosJoomla($this->banco), $this->relogio);
    }

    public function mudarEstado(): MudarEstadoDoAdministrativo
    {
        return new MudarEstadoDoAdministrativo(
            new RepositorioDeAdministrativosJoomla($this->banco),
            $this->relogio,
            (new ComposicaoDosModelos($this->banco))->apagarValores()
        );
    }

    public function guarda(): GuardaDoAdministrativo
    {
        return new GuardaDoAdministrativo(
            $this->caminhos(),
            new RepositorioDeAdministrativosJoomla($this->banco),
            new AnexosDoAdministrativoEmDisco($this->banco),
            $this->opcoes,
            new CifraSodium(),
            new RepositorioDoPredioJoomla($this->banco)
        );
    }

    public function caminhos(): RegistroDeCaminhos
    {
        return new RegistroDeCaminhos(
            new AberturaDeSc(),
            new CadastroDeProduto(),
            new Armazem(),
            new CompraDireta(),
            new Correios(),
            new Malote(),
            new Pagamentos(),
            new PrestacaoDeContas(),
            new Viagens()
        );
    }

    public function textos(): TextosDosTipos
    {
        return new TextosDosTiposJoomla($this->banco);
    }
}
