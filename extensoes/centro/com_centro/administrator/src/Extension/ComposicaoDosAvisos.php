<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Extension;

use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\AvisarAdministracao;
use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\AvisarDocumentoCorrigido;
use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\AvisarFinanceiro;
use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\EnderecosDoFinanceiro;
use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\AvisarManutencao;
use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\AvisarSeguranca;
use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\EnderecosDosAvisos;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\MandarResumoDaRecepcao;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\RepositorioDeVisitantes;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\RepositorioDeVisitas;
use Firjan\Component\Centro\Administrator\Infra\Avisos\AvisoPeloJoomla;
use Firjan\Component\Centro\Administrator\Infra\Avisos\TextoDoAviso;
use Firjan\Component\Centro\Administrator\Infra\Formularios\TextosPeloJoomla;
use Firjan\Component\Centro\Site\Helper\Formato;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Os avisos por e-mail (ADR 0006, RN-61, RN-62), com os endereços lidos a cada uso das opções do site. */
final class ComposicaoDosAvisos
{
    public static function manutencao(): AvisarManutencao
    {
        return new AvisarManutencao(self::email(), self::enderecos());
    }

    public static function administracao(RepositorioDeVisitas $visitas): AvisarAdministracao
    {
        return new AvisarAdministracao(self::email(), self::enderecos(), $visitas);
    }

    public static function seguranca(): AvisarSeguranca
    {
        return new AvisarSeguranca(self::email(), self::enderecos());
    }

    /** RN-104: o resumo diário dos visitantes, pelo mesmo correio dos avisos. */
    public static function recepcao(RepositorioDeVisitantes $visitantes, Relogio $relogio): MandarResumoDaRecepcao
    {
        return new MandarResumoDaRecepcao($visitantes, self::email(), self::enderecos(), $relogio);
    }

    /** RN-112: o e-mail da equipe do tipo, ou o geral do financeiro. */
    public static function financeiro(): AvisarFinanceiro
    {
        return new AvisarFinanceiro(self::email(), self::enderecosDoFinanceiro());
    }

    private static function enderecosDoFinanceiro(): EnderecosDoFinanceiro
    {
        $opcoes = ComponentHelper::getParams('com_centro');
        $porEquipe = [];
        foreach (['compras', 'pagamentos', 'viagens', 'protocolo'] as $equipe) {
            $porEquipe[$equipe] = (string) $opcoes->get('email_financeiro_' . $equipe, '');
        }

        return new EnderecosDoFinanceiro((string) $opcoes->get('email_financeiro', ''), $porEquipe);
    }

    /** RN-158: a correção de um documento gerado, para a equipe do formulário. */
    public static function documentoCorrigido(): AvisarDocumentoCorrigido
    {
        return new AvisarDocumentoCorrigido(self::email(), self::enderecos(), self::enderecosDoFinanceiro());
    }

    private static function email(): AvisoPeloJoomla
    {
        $container = Factory::getContainer();

        return new AvisoPeloJoomla(
            $container->get(DatabaseInterface::class),
            $container->get(MailerFactoryInterface::class),
            Formato::periodo(...),
            new TextoDoAviso(new TextosPeloJoomla($container->get(DatabaseInterface::class)))
        );
    }

    private static function enderecos(): EnderecosDosAvisos
    {
        $opcoes = ComponentHelper::getParams('com_centro');

        return new EnderecosDosAvisos(
            (string) $opcoes->get('email_manutencao_predial', ''),
            (string) $opcoes->get('email_manutencao_laboratorio', ''),
            (string) $opcoes->get('email_administracao', ''),
            (string) $opcoes->get('email_seguranca', ''),
            (string) $opcoes->get('email_recepcao', '')
        );
    }
}
