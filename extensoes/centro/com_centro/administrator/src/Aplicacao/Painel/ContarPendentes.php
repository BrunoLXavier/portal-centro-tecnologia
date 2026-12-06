<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Painel;

use InvalidArgumentException;

/**
 * O que espera a administração em cada tipo (RN-163): visitas e eventos solicitados, manutenção, acesso e
 * administrativo recebidos, notícias enviadas recebidas e sugestões pendentes. O nome do tipo é o da tela da lista,
 * para a permissão da tela valer também para o número (RN-162).
 */
final class ContarPendentes
{
    public const TIPOS = ['visitas', 'manutencoes', 'acessos', 'administrativos', 'noticiasenviadas', 'sugestoes'];

    public function __construct(private readonly RepositorioDePendentes $repositorio)
    {
    }

    public static function conhece(string $tipo): bool
    {
        return \in_array($tipo, self::TIPOS, true);
    }

    public function pendencia(string $tipo): Pendencia
    {
        if (!self::conhece($tipo)) {
            throw new InvalidArgumentException("Tipo de pendência desconhecido: {$tipo}");
        }

        return $this->repositorio->pendencia($tipo);
    }
}
