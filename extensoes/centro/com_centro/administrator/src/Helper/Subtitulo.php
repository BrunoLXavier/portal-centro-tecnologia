<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Helper;

\defined('_JEXEC') or die;

/** RN-190: a linha abaixo do título da tela, como no site; as partes vazias saem e as outras se juntam com "·". */
final class Subtitulo
{
    public static function de(string ...$partes): string
    {
        $partes = array_filter(array_map('trim', $partes), static fn (string $parte): bool => $parte !== '');

        return $partes === [] ? '' : '<p class="centro-subtitulo">'
            . htmlspecialchars(implode(' · ', $partes), ENT_QUOTES, 'UTF-8') . '</p>';
    }
}
