<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Noticias;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') or die;

/**
 * Edições da Conecta News (especificação, 6.3): cada uma é um artigo da categoria "conecta-news" com o campo
 * "Mês da edição"; cada notícia aponta para a sua edição pelo campo "Edição da Conecta News". Aberta é a edição
 * ainda não publicada, a única que o formulário de pauta oferece (RN-35).
 */
final class EdicoesDaConecta
{
    public const CAMPO_MES = 'mes-da-edicao';
    public const CAMPO_EDICAO = 'edicao-conecta';
    private const PUBLICADA = 1;
    private const DO_ARTIGO = "f.context = 'com_content.article' AND f.name = :campo";

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    /** "Dezembro de 2026". O mês é gravado em UTC pelo campo de data; HTMLHelper devolve ao fuso do site. */
    public static function rotulo(object $edicao): string
    {
        $mes = (string) ($edicao->mes ?: $edicao->publish_up ?: $edicao->created);

        return HTMLHelper::_('date', $mes, 'F') . ' de ' . HTMLHelper::_('date', $mes, 'Y');
    }

    /** Seção, fotos a mais e botão de cada notícia (chamado 68). */
    public function extras(): ExtrasDaNoticia
    {
        return new ExtrasDaNoticia($this->banco);
    }

    /** @return list<object> da mais recente para a mais antiga */
    public function todas(): array
    {
        return $this->lista($this->consulta());
    }

    /** @return list<object> */
    public function abertas(): array
    {
        return $this->lista($this->consulta()->where('c.state = 0'));
    }

    /** @return list<object> */
    public function publicadas(): array
    {
        return $this->lista($this->consulta()->where('c.state = ' . self::PUBLICADA));
    }

    /**
     * Notícias publicadas marcadas com uma edição já publicada: saem da página inicial (RN-33, resposta 2D).
     *
     * @return list<int>
     */
    public function noticiasDeEdicoesPublicadas(): array
    {
        $campo = self::CAMPO_EDICAO;
        $consulta = $this->banco->getQuery(true)
            ->select('c.id')
            ->from($this->banco->quoteName('#__fields_values', 'v'))
            ->join('INNER', $this->banco->quoteName('#__fields', 'f'), 'f.id = v.field_id AND ' . self::DO_ARTIGO)
            ->join('INNER', $this->banco->quoteName('#__content', 'c'), 'c.id = v.item_id')
            ->join('INNER', $this->banco->quoteName('#__content', 'e'), 'e.id = v.value')
            ->where('c.state = ' . self::PUBLICADA)
            ->where('e.state = ' . self::PUBLICADA)
            ->bind(':campo', $campo);

        return array_values(array_map('intval', $this->banco->setQuery($consulta)->loadColumn()));
    }

    public function edicao(int $id): ?object
    {
        $linhas = $this->lista($this->consulta()->where('c.id = :id')->bind(':id', $id, ParameterType::INTEGER));

        return $linhas[0] ?? null;
    }

    /** A publicada imediatamente anterior pelo mês da edição. */
    public function anterior(object $edicao): ?object
    {
        foreach ($this->publicadas() as $outra) {
            if ($this->mesDe($outra) < $this->mesDe($edicao)) {
                return $outra;
            }
        }

        return null;
    }

    public function edicaoDaNoticia(int $noticia): ?object
    {
        $valor = $this->valorDoCampo(self::CAMPO_EDICAO, $noticia);

        return $valor > 0 ? $this->edicao($valor) : null;
    }

    /**
     * Notícias marcadas com a edição. Na página da edição, só as publicadas (RN-34); no painel, todas.
     *
     * @return list<object>
     */
    public function noticias(int $edicao, bool $soPublicadas): array
    {
        $campo = self::CAMPO_EDICAO;
        $valor = (string) $edicao;
        $consulta = $this->banco->getQuery(true)
            ->select(['c.id', 'c.title', 'c.alias', 'c.catid', 'c.language', 'c.state', 'c.publish_up'])
            ->select(['c.introtext', 'c.fulltext', 'c.images', 'k.title AS category_title', 'e.title AS estagio'])
            ->from($this->banco->quoteName('#__content', 'c'))
            ->join('INNER', $this->banco->quoteName('#__categories', 'k'), 'k.id = c.catid')
            ->join('INNER', $this->banco->quoteName('#__fields_values', 'v'), 'v.item_id = c.id')
            ->join('INNER', $this->banco->quoteName('#__fields', 'f'), 'f.id = v.field_id AND ' . self::DO_ARTIGO)
            ->join(
                'LEFT',
                $this->banco->quoteName('#__workflow_associations', 'a'),
                "a.item_id = c.id AND a.extension = 'com_content.article'"
            )
            ->join('LEFT', $this->banco->quoteName('#__workflow_stages', 'e'), 'e.id = a.stage_id')
            ->where('v.value = :edicao')
            ->where($soPublicadas ? 'c.state = ' . self::PUBLICADA : 'c.state IN (0, 1)')
            ->bind(':campo', $campo)
            ->bind(':edicao', $valor)
            ->order(['k.lft', 'c.publish_up DESC']);

        return array_values($this->banco->setQuery($consulta)->loadObjectList());
    }

    /** @return array<int, int> notícias publicadas por edição */
    public function quantasPublicadas(): array
    {
        $campo = self::CAMPO_EDICAO;
        $consulta = $this->banco->getQuery(true)
            ->select(['v.value AS edicao', 'COUNT(*) AS quantas'])
            ->from($this->banco->quoteName('#__fields_values', 'v'))
            ->join('INNER', $this->banco->quoteName('#__fields', 'f'), 'f.id = v.field_id AND ' . self::DO_ARTIGO)
            ->join('INNER', $this->banco->quoteName('#__content', 'c'), 'c.id = v.item_id')
            ->where('c.state = ' . self::PUBLICADA)
            ->bind(':campo', $campo)
            ->group('v.value');

        return array_map('intval', $this->banco->setQuery($consulta)->loadAssocList('edicao', 'quantas'));
    }

    private function consulta(): QueryInterface
    {
        $campo = self::CAMPO_MES;

        return $this->banco->getQuery(true)
            ->select(['c.id', 'c.title', 'c.alias', 'c.catid', 'c.language', 'c.state', 'c.publish_up', 'c.created'])
            ->select(['c.introtext', 'c.fulltext', 'm.value AS mes'])
            ->from($this->banco->quoteName('#__content', 'c'))
            ->join('INNER', $this->banco->quoteName('#__categories', 'k'), 'k.id = c.catid')
            ->join('LEFT', $this->banco->quoteName('#__fields', 'f'), self::DO_ARTIGO)
            ->join('LEFT', $this->banco->quoteName('#__fields_values', 'm'), 'm.field_id = f.id AND m.item_id = c.id')
            ->where("k.path = 'conecta-news'")
            ->where('c.state IN (0, 1)')
            ->bind(':campo', $campo);
    }

    /** @return list<object> */
    private function lista(QueryInterface $consulta): array
    {
        $linhas = array_values($this->banco->setQuery($consulta)->loadObjectList());
        usort($linhas, fn (object $a, object $b): int => strcmp($this->mesDe($b), $this->mesDe($a)));

        return $linhas;
    }

    private function mesDe(object $edicao): string
    {
        return (string) ($edicao->mes ?: $edicao->publish_up ?: $edicao->created);
    }

    private function valorDoCampo(string $nome, int $artigo): int
    {
        $item = (string) $artigo;
        $consulta = $this->banco->getQuery(true)
            ->select('v.value')
            ->from($this->banco->quoteName('#__fields_values', 'v'))
            ->join('INNER', $this->banco->quoteName('#__fields', 'f'), 'f.id = v.field_id')
            ->where("f.context = 'com_content.article' AND f.name = :campo")
            ->where('v.item_id = :artigo')
            ->bind(':campo', $nome)
            ->bind(':artigo', $item);

        return (int) $this->banco->setQuery($consulta)->loadResult();
    }
}
