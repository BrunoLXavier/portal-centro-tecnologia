<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Predio;

/**
 * RN-145: os cargos que só a ficha do gestor dá; ninguém os escolhe no perfil. Gerente pode pedir sala ocupada
 * (RN-15, chamado 22).
 */
enum CargoDeGestor: string
{
    case Coordenador = 'Coordenador';
    case Gerente = 'Gerente';

    /** Se o nome de um cargo da lista Cargos é um destes, sem diferença de maiúsculas e espaços. */
    public static function reservado(string $nome): bool
    {
        $nome = mb_strtolower(trim($nome));

        return array_filter(self::cases(), static fn (self $cargo): bool => mb_strtolower($cargo->value) === $nome)
            !== [];
    }
}
