<?php

declare(strict_types=1);

namespace Firjan\Plugin\Workflow\Centro;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;
use RuntimeException;

\defined('_JEXEC') or die;

/** Lê do banco o que as regras de publicação precisam saber de um artigo, da sua categoria e da transição. */
final class LeitorDoArtigo
{
    public const NOTICIA = 'noticia';
    public const CASE = 'case';
    private const CONTEXTO = 'com_content.article';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    /** Notícia é qualquer categoria da árvore "noticias"; case, a categoria "cases". */
    public function tipo(int $categoria): ?string
    {
        $consulta = $this->banco->getQuery(true)
            ->select('path')
            ->from($this->banco->quoteName('#__categories'))
            ->where('id = :id')
            ->bind(':id', $categoria, ParameterType::INTEGER);
        $caminho = (string) $this->banco->setQuery($consulta)->loadResult();

        return match (true) {
            $caminho === 'noticias' || str_starts_with($caminho, 'noticias/') => self::NOTICIA,
            $caminho === 'cases' => self::CASE,
            default => null,
        };
    }

    /**
     * Sem transição, o artigo fica no estado em que está; publicar e não publicar só mudam por transição.
     *
     * @return array{publicando: bool, estagio: string}
     */
    public function destino(int $transicao, int $estadoAtual): array
    {
        if ($transicao <= 0) {
            return ['publicando' => $estadoAtual === 1, 'estagio' => ''];
        }
        $consulta = $this->banco->getQuery(true)
            ->select(['t.options', 't.to_stage_id'])
            ->from($this->banco->quoteName('#__workflow_transitions', 't'))
            ->where('t.id = :id')
            ->bind(':id', $transicao, ParameterType::INTEGER);

        return $this->destinoDaTransicao($this->banco->setQuery($consulta)->loadObject(), $estadoAtual);
    }

    /** @return array{publicando: bool, estagio: string} */
    public function destinoDaTransicao(?object $transicao, int $estadoAtual): array
    {
        if ($transicao === null) {
            return ['publicando' => $estadoAtual === 1, 'estagio' => ''];
        }
        $publicacao = (string) (new Registry($transicao->options ?? '{}'))->get('publishing', '');
        $estagio = (int) ($transicao->to_stage_id ?? 0);
        $consulta = $this->banco->getQuery(true)
            ->select('title')
            ->from($this->banco->quoteName('#__workflow_stages'))
            ->where('id = :id')
            ->bind(':id', $estagio, ParameterType::INTEGER);

        return [
            // Transição que só muda o estágio deixa o estado como está.
            'publicando' => $publicacao === '' ? $estadoAtual === 1 : $publicacao === '1',
            'estagio' => (string) $this->banco->setQuery($consulta)->loadResult(),
        ];
    }

    /** @return object{catid: int, state: int, titulo: string, imagens: array<mixed>} */
    public function artigo(int $id): object
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['catid', 'state', 'title', 'images'])
            ->from($this->banco->quoteName('#__content'))
            ->where('id = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $linha = $this->banco->setQuery($consulta)->loadObject()
            ?? throw new RuntimeException("Artigo {$id} não encontrado.");

        return (object) [
            'catid' => (int) $linha->catid,
            'state' => (int) $linha->state,
            'titulo' => (string) $linha->title,
            'imagens' => (new Registry($linha->images))->toArray(),
        ];
    }

    /** @return array<string, string> valores dos campos personalizados do artigo, pelo nome do campo */
    public function campos(int $artigo): array
    {
        $contexto = self::CONTEXTO;
        $consulta = $this->banco->getQuery(true)
            ->select(['f.name', 'v.value'])
            ->from($this->banco->quoteName('#__fields_values', 'v'))
            ->join('INNER', $this->banco->quoteName('#__fields', 'f'), 'f.id = v.field_id')
            ->where('f.context = :contexto')
            ->where('v.item_id = :artigo')
            ->bind(':contexto', $contexto)
            ->bind(':artigo', $artigo, ParameterType::STRING);

        return array_map('strval', $this->banco->setQuery($consulta)->loadAssocList('name', 'value'));
    }

    public function guardarCategoriaSugerida(int $artigo, int $categoria): void
    {
        $campo = $this->idDoCampo('categoria-sugerida');
        $consulta = $this->banco->getQuery(true)
            ->select('title')
            ->from($this->banco->quoteName('#__categories'))
            ->where('id = :id')
            ->bind(':id', $categoria, ParameterType::INTEGER);
        $titulo = (string) $this->banco->setQuery($consulta)->loadResult();
        if ($campo === 0 || $titulo === '') {
            return;
        }
        $valor = (object) ['field_id' => $campo, 'item_id' => (string) $artigo, 'value' => $titulo];
        $this->banco->insertObject('#__fields_values', $valor);
    }

    private function idDoCampo(string $nome): int
    {
        $contexto = self::CONTEXTO;
        $consulta = $this->banco->getQuery(true)
            ->select('id')
            ->from($this->banco->quoteName('#__fields'))
            ->where('context = :contexto')
            ->where('name = :nome')
            ->bind(':contexto', $contexto)
            ->bind(':nome', $nome);

        return (int) $this->banco->setQuery($consulta)->loadResult();
    }
}
