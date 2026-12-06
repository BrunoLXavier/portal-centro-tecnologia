<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Modelos;

/** RN-157: os estados em que o pedido acabou e os valores dos documentos gerados se apagam. */
final class FimDoPedido
{
    public const ADMINISTRATIVO = 'administrativo';
    public const ACESSO = 'acesso';
    public const EVENTO = 'evento';

    private const FINS = [
        self::ADMINISTRATIVO => ['concluido', 'nao_atendido'],
        self::ACESSO => ['liberado', 'nao_atendido'],
        self::EVENTO => ['realizada', 'recusada', 'cancelada'],
    ];

    public static function chegou(string $formulario, string $estado): bool
    {
        return in_array($estado, self::FINS[$formulario] ?? [], true);
    }

    /** @return list<string> os estados de fim do formulário, para a rotina diária */
    public static function estados(string $formulario): array
    {
        return self::FINS[$formulario] ?? [];
    }
}
