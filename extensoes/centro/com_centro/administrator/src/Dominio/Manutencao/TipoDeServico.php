<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Manutencao;

/** Tipo de serviço da manutenção (RN-57): escolha fixa, que também escolhe o e-mail do aviso (RN-61). */
enum TipoDeServico: string
{
    case Predial = 'predial';
    case Laboratorio = 'laboratorio';
}
