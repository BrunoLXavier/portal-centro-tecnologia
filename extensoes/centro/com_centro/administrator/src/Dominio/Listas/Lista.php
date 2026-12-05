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
     * As listas da tela de listas. Plataformas saiu (RN-134): a coordenação vem dos gestores; a lista fica só para
     * ler os pedidos administrativos de antes.
     *
     * @return list<self>
     */
    public static function naTelaDeListas(): array
    {
        return array_values(array_filter(self::cases(), static fn (self $lista): bool => $lista !== self::Plataformas));
    }

    /** RN-04: só onde a lista não prevê tudo o formulário oferece "Não está na lista". */
    public function aceitaNaoEstaNaLista(): bool
    {
        return $this === self::OrganizacoesVisitantes || $this === self::ObjetivosVisita;
    }
}
