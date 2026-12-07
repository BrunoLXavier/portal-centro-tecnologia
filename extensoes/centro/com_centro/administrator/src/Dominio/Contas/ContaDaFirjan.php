<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Contas;

/** Quem é da Firjan para o site (RN-174, RN-176): e-mail @firjan.com.br e, na Microsoft, o diretório da Firjan. */
final class ContaDaFirjan
{
    public const DOMINIO = 'firjan.com.br';

    public static function eEmailDaFirjan(string $email): bool
    {
        $email = mb_strtolower(trim($email));

        return str_ends_with($email, '@' . self::DOMINIO) && substr_count($email, '@') === 1;
    }

    /** Convidado de outro domínio no diretório da Firjan, ou token de outro diretório, não entra (RN-174). */
    public static function eDaFirjan(IdentidadeMicrosoft $identidade, string $diretorioDaFirjan): bool
    {
        return $identidade->oid !== ''
            && strcasecmp($identidade->diretorio, $diretorioDaFirjan) === 0
            && self::eEmailDaFirjan($identidade->email);
    }
}
