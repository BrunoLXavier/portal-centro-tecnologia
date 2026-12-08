<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Listas;

/**
 * As listas de seleção da especificação (6.0), as seções da Conecta News (chamado 68) e as listas do Microsoft
 * Forms (RN-29, RN-88, RN-108); as opções ficam no banco.
 */
enum Lista: string
{
    case Salas = 'Salas';
    case TiposSolicitacao = 'TiposSolicitacao';
    case ObjetivosVisita = 'ObjetivosVisita';
    case OrganizacoesVisitantes = 'OrganizacoesVisitantes';
    case Cargos = 'Cargos';
    case MotivosRecusaCancelamento = 'MotivosRecusaCancelamento';
    case MotivosNaoPublicacao = 'MotivosNaoPublicacao';
    case SecoesConecta = 'SecoesConecta';
    case AreasInteresse = 'AreasInteresse';
    case Laboratorios = 'Laboratorios';
    case Alimentacao = 'Alimentacao';
    case PublicosEvento = 'PublicosEvento';
    case NecessidadesEvento = 'NecessidadesEvento';
    case FormatosEventoExterno = 'FormatosEventoExterno';
    case Participacoes = 'Participacoes';
    case TiposContratacao = 'TiposContratacao';
    case AcessosHub = 'AcessosHub';
    case AcessosComuns = 'AcessosComuns';
    case AreasRestritas = 'AreasRestritas';
    case Plataformas = 'Plataformas';
    case Rubricas = 'Rubricas';
    case CentrosCusto = 'CentrosCusto';
    case LocaisEntrega = 'LocaisEntrega';
    case ItensContabeis = 'ItensContabeis';
    case ClassesValor = 'ClassesValor';

    /**
     * As listas da tela de listas, por assunto e na ordem da coluna (RN-164). Plataformas fica de fora (RN-134): a
     * coordenação vem dos gestores; a lista fica só para ler os pedidos administrativos de antes.
     *
     * @return array<string, list<self>> pelo assunto: visitas, acesso, noticias, contabil e pessoas
     */
    public static function porAssunto(): array
    {
        return [
            'visitas' => [
                self::Salas,
                self::TiposSolicitacao,
                self::ObjetivosVisita,
                self::OrganizacoesVisitantes,
                self::MotivosRecusaCancelamento,
                self::AreasInteresse,
                self::Laboratorios,
                self::Alimentacao,
                self::PublicosEvento,
                self::NecessidadesEvento,
                self::FormatosEventoExterno,
            ],
            'acesso' => [self::TiposContratacao, self::AcessosHub, self::AcessosComuns, self::AreasRestritas],
            'noticias' => [self::SecoesConecta, self::MotivosNaoPublicacao, self::Participacoes],
            'contabil' => [
                self::Rubricas,
                self::CentrosCusto,
                self::ItensContabeis,
                self::ClassesValor,
                self::LocaisEntrega,
            ],
            'pessoas' => [self::Cargos],
        ];
    }

    /**
     * RN-179 e RN-181: as listas que terminam com "Outro" nos formulários do site. Ficam de fora as que só o painel
     * usa (motivos, seções da Conecta News) e Plataformas, que só lê pedidos antigos.
     */
    public function aceitaOutro(): bool
    {
        return !in_array(
            $this,
            [self::MotivosRecusaCancelamento, self::MotivosNaoPublicacao, self::SecoesConecta, self::Plataformas],
            true
        );
    }

    /** RN-179: lista de várias escolhas, em que o "Outro" pede um item por linha. */
    public function deVarias(): bool
    {
        return in_array(
            $this,
            [
                self::Laboratorios, self::PublicosEvento, self::NecessidadesEvento, self::AcessosHub,
                self::AcessosComuns, self::OrganizacoesVisitantes,
            ],
            true
        );
    }

    /** RN-04: só onde a lista não prevê tudo o formulário oferece "Não está na lista". */
    public function aceitaNaoEstaNaLista(): bool
    {
        return $this === self::OrganizacoesVisitantes || $this === self::ObjetivosVisita;
    }
}
