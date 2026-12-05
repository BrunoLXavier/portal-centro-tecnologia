<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Joomla\CMS\Factory;
use Joomla\CMS\Filter\OutputFilter;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Blocos da página inicial (ADR 0010): os módulos publicados da posição "inicio" com o título à mostra, na ordem
 * do Gerenciador de módulos (RN-149). Dá ao estilo "bloco" do tema o título, a frase (Nota), a âncora e a classe
 * de cada bloco (RN-150), e ao menu do site os mesmos itens, na mesma ordem (RN-126).
 */
final class BlocosDaInicial
{
    public const POSICAO = 'inicio';

    /** Classe de cada bloco pelo leiaute do módulo: o CSS do tema vem de antes do ADR 0010. */
    private const CLASSES = [
        'centro:destaques' => 'bloco-noticias',
        'centro:numeros' => 'bloco-numeros',
        'centro:predio' => 'bloco-predio',
        'centro:participe' => 'bloco-participe',
    ];

    /** @var array<int, array{titulo: string, nota: string, ancora: string, classe: string, novidade: bool}>|null */
    private static ?array $blocos = null;

    /** @return list<array{titulo: string, ancora: string}> */
    public static function doMenu(): array
    {
        return array_values(array_map(
            static fn (array $bloco): array => ['titulo' => $bloco['titulo'], 'ancora' => $bloco['ancora']],
            self::blocos()
        ));
    }

    /** @return array{titulo: string, nota: string, ancora: string, classe: string, novidade: bool}|null */
    public static function doModulo(int $id): ?array
    {
        return self::blocos()[$id] ?? null;
    }

    /**
     * O título sem acentos, em minúsculas, com hífens; repetido, ganha -2, -3 (RN-150).
     *
     * @param list<string> $usadas
     */
    public static function ancora(string $titulo, array $usadas): string
    {
        $base = OutputFilter::stringURLSafe($titulo) ?: 'bloco';
        $ancora = $base;
        for ($n = 2; \in_array($ancora, $usadas, true); $n++) {
            $ancora = $base . '-' . $n;
        }

        return $ancora;
    }

    /** @return array<int, array{titulo: string, nota: string, ancora: string, classe: string, novidade: bool}> */
    private static function blocos(): array
    {
        if (self::$blocos !== null) {
            return self::$blocos;
        }
        $banco = Factory::getContainer()->get(DatabaseInterface::class);
        $posicao = self::POSICAO;
        $niveis = Factory::getApplication()->getIdentity()?->getAuthorisedViewLevels() ?? [1];
        $consulta = $banco->getQuery(true)
            ->select($banco->quoteName(['id', 'title', 'note', 'module', 'params']))
            ->from($banco->quoteName('#__modules'))
            ->where('client_id = 0')
            ->where('published = 1')
            ->where('showtitle = 1')
            ->where($banco->quoteName('position') . ' = :posicao')
            ->bind(':posicao', $posicao, ParameterType::STRING)
            ->whereIn('access', array_map('intval', $niveis))
            ->order('ordering ASC, id ASC');
        self::$blocos = [];
        foreach ($banco->setQuery($consulta)->loadObjectList() as $modulo) {
            self::$blocos[(int) $modulo->id] = self::bloco($modulo, array_column(self::$blocos, 'ancora'));
        }

        return self::$blocos;
    }

    /**
     * @param list<string> $usadas
     * @return array{titulo: string, nota: string, ancora: string, classe: string, novidade: bool}
     */
    private static function bloco(object $modulo, array $usadas): array
    {
        $leiaute = (string) (new Registry((string) $modulo->params))->get('layout', '');
        $classe = self::CLASSES[$leiaute] ?? '';

        return [
            'titulo' => (string) $modulo->title,
            'nota' => (string) $modulo->note,
            'ancora' => self::ancora((string) $modulo->title, $usadas),
            'classe' => $classe,
            'novidade' => match (true) {
                $modulo->module === 'mod_centro_agenda' => Novidades::naAgenda(),
                $classe === 'bloco-noticias' => Novidades::nasNoticias(),
                default => false,
            },
        ];
    }
}
