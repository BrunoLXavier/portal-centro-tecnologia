<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formularios;

/** Confere um texto antes de salvar: marcador desconhecido e e-mail sem {link} recusam (RN-122, RN-124). */
final class ConferenciaDoTexto
{
    public const CURTO_MAXIMO = 255;
    public const LONGO_MAXIMO = 4000;

    public static function erro(TextoDoCatalogo $texto, string $valor): ?string
    {
        if (trim($valor) === '') {
            return 'Escreva o texto ou use "Voltar ao padrão".';
        }
        $maximo = $texto->longo ? self::LONGO_MAXIMO : self::CURTO_MAXIMO;
        if (mb_strlen($valor) > $maximo) {
            return 'Use até ' . $maximo . ' caracteres.';
        }
        $desconhecidos = array_diff(Marcadores::doTexto($valor), $texto->marcadores);
        if ($desconhecidos !== []) {
            return 'Este texto não aceita {' . implode('}, {', $desconhecidos) . '}.';
        }
        if ($texto->linkObrigatorio && !in_array('link', Marcadores::doTexto($valor), true)) {
            return 'O e-mail precisa de {link}, para quem recebe chegar à ficha.';
        }

        return null;
    }

    /** @return list<string> os marcadores do catálogo que o texto deixou de usar: salva, com aviso (RN-122) */
    public static function tirados(TextoDoCatalogo $texto, string $valor): array
    {
        return array_values(array_diff($texto->marcadores, Marcadores::doTexto($valor)));
    }
}
