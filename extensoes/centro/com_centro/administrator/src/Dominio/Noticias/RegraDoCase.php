<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Noticias;

/**
 * RN-41: case só fica publicado se estiver liberado para divulgação interna. Vale ao publicar e também
 * ao salvar um case já publicado: desmarcar a liberação dele é recusado.
 */
final class RegraDoCase
{
    public const NAO_LIBERADO = 'case_nao_liberado';

    /** @return list<string> */
    public static function violacoes(bool $liberado, bool $publicando): array
    {
        return $publicando && !$liberado ? [self::NAO_LIBERADO] : [];
    }
}
