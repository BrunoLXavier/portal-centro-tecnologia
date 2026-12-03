<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Noticias;

/**
 * RN-31: foto é opcional; com foto, a descrição é sempre obrigatória, e a notícia só fica publicada
 * com a autorização de uso de imagem respondida pelo autor.
 */
final class RegraDaFoto
{
    public const SEM_DESCRICAO = 'foto_sem_descricao';
    public const SEM_AUTORIZACAO = 'foto_sem_autorizacao';

    /** @return list<string> */
    public static function violacoes(bool $temFoto, string $textoAlternativo, bool $autorizada, bool $publicando): array
    {
        if (!$temFoto) {
            return [];
        }
        $violacoes = [];
        if (trim($textoAlternativo) === '') {
            $violacoes[] = self::SEM_DESCRICAO;
        }
        if ($publicando && !$autorizada) {
            $violacoes[] = self::SEM_AUTORIZACAO;
        }

        return $violacoes;
    }
}
