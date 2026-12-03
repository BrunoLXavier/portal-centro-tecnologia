<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Joomla\CMS\Factory;
use Joomla\Component\Content\Administrator\Model\ArticleModel;

\defined('_JEXEC') or die;

/** Duas edições fictícias da Conecta News: a do mês corrente, publicada, e a do mês seguinte, aberta (RN-35). */
trait ComEdicoesDeExemplo
{
    private const MESES = [
        1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho',
        'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro',
    ];

    /** @return array{publicada: int, aberta: int} */
    private function criarEdicoesDeExemplo(ArticleModel $modelo): array
    {
        $ids = [];
        foreach (['publicada' => 'first day of this month', 'aberta' => 'first day of next month'] as $tipo => $mes) {
            // Meia-noite de São Paulo em UTC, como o campo de data grava.
            $dia = Factory::getDate($mes . ' 03:00');
            $ids[$tipo] = $this->salvarArtigo($modelo, [
                'title' => 'Conecta News, ' . self::MESES[(int) $dia->format('n')] . ' de ' . $dia->format('Y'),
                'catid' => $this->idDaCategoria('conecta-news'),
                'articletext' => '<p>O que aconteceu no Centro de Tecnologia no mês, contado por quem trabalha aqui.'
                    . ' Texto fictício.</p>',
                'publish_up' => $dia->toSql(),
            ]);
            $this->gravarCampo('mes-da-edicao', $ids[$tipo], $dia->toSql());
        }
        $this->publicar($modelo, $ids['publicada']);

        return $ids;
    }
}
