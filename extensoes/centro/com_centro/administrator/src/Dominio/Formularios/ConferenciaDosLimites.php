<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formularios;

/** RN-118: só os limites que o tipo tem, de 1 até o teto do campo e, em anexos, do servidor. */
final class ConferenciaDosLimites
{
    public static function erro(CampoDoCatalogo $campo, ?Limites $limites, TetoDoServidor $teto): ?string
    {
        if ($limites === null) {
            return null;
        }
        $permitidos = $campo->tipo->limitesQueTem();
        foreach ($limites->valores() as $chave => $valor) {
            $erro = in_array($chave, $permitidos, true)
                ? self::doValor($chave, $valor, $campo, $teto)
                : 'Este campo não tem esse limite.';
            if ($erro !== null) {
                return $erro;
            }
        }

        return self::doNumero($campo->padrao->comAjuste($limites)) ?? self::doEnvio($campo, $limites, $teto);
    }

    private static function doValor(string $chave, int $valor, CampoDoCatalogo $campo, TetoDoServidor $teto): ?string
    {
        $tetoDoCampo = $campo->teto->valores()[$chave] ?? null;
        if ($chave === 'minimo') {
            return $tetoDoCampo !== null && $valor < $tetoDoCampo ? "Use no mínimo {$tetoDoCampo}." : null;
        }
        if ($chave !== 'maximo' && $valor < 1) {
            return 'Use no mínimo 1.';
        }
        if ($chave === 'megabytes') {
            $porArquivo = $teto->megabytesPorArquivo();
            $tetoDoCampo = $tetoDoCampo === null ? $porArquivo : min($tetoDoCampo, $porArquivo);
        }

        return $tetoDoCampo !== null && $valor > $tetoDoCampo ? "Use até {$tetoDoCampo}." : null;
    }

    private static function doNumero(Limites $limites): ?string
    {
        $invertidos = $limites->minimo !== null && $limites->maximo !== null && $limites->minimo > $limites->maximo;

        return $invertidos ? 'O mínimo passa do máximo.' : null;
    }

    private static function doEnvio(CampoDoCatalogo $campo, Limites $limites, TetoDoServidor $teto): ?string
    {
        if ($campo->tipo !== TipoDeCampo::Anexo) {
            return null;
        }
        $efetivos = $campo->padrao->comAjuste($limites);
        $arquivos = $efetivos->arquivos ?? 1;
        $megabytes = $efetivos->megabytes ?? 0;
        $soma = $arquivos * $megabytes;
        $porEnvio = $teto->megabytesPorEnvio();
        if ($soma <= $porEnvio) {
            return null;
        }

        $quantos = $arquivos === 1 ? '1 arquivo de até' : "{$arquivos} arquivos de até";
        $somam = $arquivos === 1 ? 'soma' : 'somam';

        return "{$quantos} {$megabytes} MB {$somam} {$soma} MB, acima dos {$porEnvio} MB que o servidor "
            . 'aceita por envio. Diminua um dos dois.';
    }
}
