<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Helper;

use Blx\Component\Achados\Administrator\Dominio\TipoMarcacao;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** Textos curtos das telas de achados: "1 erro, 1 sugestão". */
final class Resumo
{
    /** @param array<string, int> $porTipo quantidade de marcações por tipo */
    public static function marcacoes(array $porTipo): string
    {
        $partes = [];
        foreach ([TipoMarcacao::Erro, TipoMarcacao::Atencao, TipoMarcacao::Sugestao] as $tipo) {
            $quantas = $porTipo[$tipo->value] ?? 0;
            if ($quantas > 0) {
                $partes[] = Text::plural('COM_ACHADOS_N_' . strtoupper($tipo->value), $quantas);
            }
        }

        return $partes === [] ? Text::_('COM_ACHADOS_SEM_MARCACOES') : implode(', ', $partes);
    }

    /** O título da tela que a pessoa registrou, ou o endereço quando a tela não tem título. */
    public static function tela(object $achado): string
    {
        $titulo = trim((string) $achado->titulo_tela);

        return $titulo !== '' ? $titulo : (string) $achado->endereco;
    }
}
