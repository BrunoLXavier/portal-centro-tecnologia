<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Firjan\Component\Centro\Administrator\Dominio\PaginaInicial\BlocosDaPagina;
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

    /** @var array<int, array{titulo: string, nota: string, ancora: string, classe: string, novidade: bool}>|null */
    private static ?array $blocos = null;

    /** @return list<array{titulo: string, ancora: string}> */
    public static function doMenu(): array
    {
        return BlocosDaPagina::menu(self::blocos());
    }

    /** @return array{titulo: string, nota: string, ancora: string, classe: string, novidade: bool}|null */
    public static function doModulo(int $id): ?array
    {
        return self::blocos()[$id] ?? null;
    }

    /** @return array<int, array{titulo: string, nota: string, ancora: string, classe: string, novidade: bool}> */
    private static function blocos(): array
    {
        if (self::$blocos !== null) {
            return self::$blocos;
        }
        $modulos = [];
        $tipos = [];
        foreach (self::modulosDaPosicao() as $linha) {
            $modulos[] = [
                'id' => (int) $linha->id,
                'titulo' => (string) $linha->title,
                'mostraTitulo' => (int) $linha->showtitle === 1,
                'nota' => (string) $linha->note,
                'leiaute' => (string) (new Registry((string) $linha->params))->get('layout', ''),
            ];
            $tipos[(int) $linha->id] = (string) $linha->module;
        }
        $paraEndereco = static fn (string $titulo): string => OutputFilter::stringURLSafe($titulo);
        self::$blocos = [];
        foreach (BlocosDaPagina::montar($modulos, $paraEndereco) as $id => $bloco) {
            self::$blocos[$id] = $bloco + ['novidade' => match (true) {
                $tipos[$id] === 'mod_centro_agenda' => Novidades::naAgenda(),
                $bloco['classe'] === 'bloco-noticias' => Novidades::nasNoticias(),
                default => false,
            }];
        }

        return self::$blocos;
    }

    /** @return list<\stdClass> os módulos publicados da posição que a pessoa pode ver, na ordem do painel */
    private static function modulosDaPosicao(): array
    {
        $banco = Factory::getContainer()->get(DatabaseInterface::class);
        $posicao = self::POSICAO;
        $niveis = Factory::getApplication()->getIdentity()?->getAuthorisedViewLevels() ?? [1];
        $consulta = $banco->getQuery(true)
            ->select($banco->quoteName(['id', 'title', 'showtitle', 'note', 'module', 'params']))
            ->from($banco->quoteName('#__modules'))
            ->where('client_id = 0')
            ->where('published = 1')
            ->where($banco->quoteName('position') . ' = :posicao')
            ->bind(':posicao', $posicao, ParameterType::STRING)
            ->whereIn('access', array_map('intval', $niveis))
            ->order('ordering ASC, id ASC');

        return $banco->setQuery($consulta)->loadObjectList();
    }
}
