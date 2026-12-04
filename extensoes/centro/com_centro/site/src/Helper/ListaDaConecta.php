<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Noticias\EdicoesDaConecta;
use Joomla\CMS\HTML\HTMLHelper;

\defined('_JEXEC') or die;

/**
 * Lista da Conecta News (RN-45): as edições publicadas, da mais recente para a mais antiga, com filtro por ano e
 * busca no nome da edição e nos títulos das notícias. Cada edição leva as três primeiras notícias, com a seção.
 */
final class ListaDaConecta
{
    public const NOTICIAS_NA_LISTA = 3;

    /** @return list<int> os anos com edição publicada, do mais recente ao mais antigo */
    public static function anos(): array
    {
        $anos = array_map(
            static fn (object $edicao): int => self::ano($edicao),
            CentroComponent::instancia()->edicoes()->publicadas()
        );

        return array_values(array_unique($anos));
    }

    /**
     * @param int $ano 0 para todos
     * @return list<array{edicao: object, rotulo: string, noticias: list<array{titulo: string, secao: string}>,
     *     total: int}>
     */
    public static function edicoes(int $ano, string $busca): array
    {
        $edicoes = CentroComponent::instancia()->edicoes();
        $secoes = self::nomesDasSecoes();
        $lista = [];
        foreach ($edicoes->publicadas() as $edicao) {
            if ($ano > 0 && self::ano($edicao) !== $ano) {
                continue;
            }
            $noticias = $edicoes->noticias((int) $edicao->id, true);
            $rotulo = EdicoesDaConecta::rotulo($edicao);
            $titulos = array_map(static fn (object $noticia): string => (string) $noticia->title, $noticias);
            if ($busca !== '' && !self::contem([$rotulo, (string) $edicao->title, ...$titulos], $busca)) {
                continue;
            }
            $lista[] = [
                'edicao' => $edicao,
                'rotulo' => $rotulo,
                'noticias' => self::primeiras($edicoes, $noticias, $secoes),
                'total' => count($noticias),
            ];
        }

        return $lista;
    }

    /**
     * @param list<object> $noticias
     * @param array<int, string> $secoes
     * @return list<array{titulo: string, secao: string}>
     */
    private static function primeiras(EdicoesDaConecta $edicoes, array $noticias, array $secoes): array
    {
        $primeiras = array_slice($noticias, 0, self::NOTICIAS_NA_LISTA);
        $extras = $edicoes->extras()->deArtigos(array_map(static fn (object $n): int => (int) $n->id, $primeiras));

        return array_map(static fn (object $noticia): array => [
            'titulo' => (string) $noticia->title,
            'secao' => $secoes[$extras[(int) $noticia->id]['secao']] ?? '',
        ], $primeiras);
    }

    /** @return array<int, string> */
    private static function nomesDasSecoes(): array
    {
        $nomes = [];
        foreach (CentroComponent::instancia()->repositorioDeOpcoes()->todas(Lista::SecoesConecta) as $secao) {
            $nomes[(int) $secao->id] = $secao->nome;
        }

        return $nomes;
    }

    /** @param list<string> $textos */
    private static function contem(array $textos, string $busca): bool
    {
        foreach ($textos as $texto) {
            if (mb_stripos($texto, $busca) !== false) {
                return true;
            }
        }

        return false;
    }

    /** O ano da edição no fuso do site, pelo mesmo mês do rótulo. */
    private static function ano(object $edicao): int
    {
        $mes = (string) ($edicao->mes ?: $edicao->publish_up ?: $edicao->created);

        return (int) HTMLHelper::_('date', $mes, 'Y');
    }
}
