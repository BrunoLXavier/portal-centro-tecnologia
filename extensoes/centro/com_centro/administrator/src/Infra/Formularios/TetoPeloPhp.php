<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Formularios;

use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\TetoDoServidorAtual;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TetoDoServidor;

\defined('_JEXEC') or die;

/** O teto dos anexos pelo PHP do servidor: upload_max_filesize por arquivo e post_max_size por envio (RN-118). */
final class TetoPeloPhp implements TetoDoServidorAtual
{
    public function ler(): TetoDoServidor
    {
        return new TetoDoServidor(
            self::bytes((string) ini_get('upload_max_filesize')),
            self::bytes((string) ini_get('post_max_size'))
        );
    }

    /** "11M", "60M", "1G" ou um número de bytes; 0 no post_max_size é "sem limite" no PHP. */
    public static function bytes(string $valor): int
    {
        $valor = trim($valor);
        $numero = (int) $valor;
        $multiplicador = match (strtoupper(substr($valor, -1))) {
            'G' => 1024 ** 3,
            'M' => 1024 ** 2,
            'K' => 1024,
            default => 1,
        };

        return $numero <= 0 ? PHP_INT_MAX : $numero * $multiplicador;
    }
}
