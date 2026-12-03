<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Listas;

/** As nove listas de seleção da especificação (6.0); as opções de cada uma ficam no banco. */
enum Lista: string
{
    case Salas = 'Salas';
    case TiposSolicitacao = 'TiposSolicitacao';
    case UnidadesSolicitantes = 'UnidadesSolicitantes';
    case ObjetivosVisita = 'ObjetivosVisita';
    case OrganizacoesVisitantes = 'OrganizacoesVisitantes';
    case Cargos = 'Cargos';
    case MotivosRecusaCancelamento = 'MotivosRecusaCancelamento';
    case MotivosNaoPublicacao = 'MotivosNaoPublicacao';
    case SetoresCases = 'SetoresCases';

    /** RN-04: só onde a lista não prevê tudo o formulário oferece "Não está na lista". */
    public function aceitaNaoEstaNaLista(): bool
    {
        return $this === self::OrganizacoesVisitantes || $this === self::ObjetivosVisita;
    }
}
