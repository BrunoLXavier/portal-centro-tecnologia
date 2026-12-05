<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Parte do centro:configurar dos chamados 109 e 110 (ADR 0010, RN-149): a página inicial passa a ser os módulos da
 * posição "inicio". Uma vez só, com a posição vazia, cria os dois módulos da agenda e leva os blocos de antes para
 * lá, com os títulos e as frases que o tema mostrava. Depois, a ordem, os títulos e as notas são da administração.
 */
trait ConfigurarInicial
{
    private const POSICAO_INICIAL = 'inicio';

    /** Os blocos de antes, na ordem da página: [módulo, leiaute, título, mostrar título, nota]. */
    private const BLOCOS_DE_ANTES = [
        ['mod_articles', 'centro:destaques', 'Notícias', 1, 'O que está acontecendo nas equipes.'],
        ['mod_articles', 'centro:noticias', 'Notícias (lista)', 0, ''],
        ['mod_articles', 'centro:numeros', 'Unidade', 1, 'O Centro de Tecnologia em números.'],
        ['mod_custom', 'centro:predio', 'Contatos', 1, 'Quem procurar em cada unidade e coordenação.'],
        ['mod_custom', 'centro:participe', 'Pedidos', 1,
            'Peça uma visita, um evento, manutenção, acesso ou apoio administrativo.'],
    ];

    private function levarBlocosParaInicial(): void
    {
        if ($this->modulosNaInicial() !== []) {
            return;
        }
        $this->criarModuloDaAgenda('Agenda', 1, ['mostrar' => 'hoje', 'agenda_completa' => 0], [1,
            'Visitas e eventos desta semana no prédio.']);
        $this->criarModuloDaAgenda('Agenda da semana', 2, ['mostrar' => 'semana', 'agenda_completa' => 1], [0, '']);
        $banco = Factory::getContainer()->get(DatabaseInterface::class);
        foreach (self::BLOCOS_DE_ANTES as $ordem => [$modulo, $leiaute, $titulo, $mostrarTitulo, $nota]) {
            $id = $this->idDoModulo($modulo, $leiaute, false);
            if ($id === 0) {
                continue;
            }
            $linha = (object) ['id' => $id, 'position' => self::POSICAO_INICIAL, 'ordering' => $ordem + 3,
                'title' => $titulo, 'showtitle' => $mostrarTitulo, 'note' => $nota];
            $banco->updateObject('#__modules', $linha, 'id');
        }
    }

    /** Depois da migração, o bloco já está na posição "inicio" e é da administração: o configurar não mexe nele. */
    private function jaNaInicial(string $modulo, string $leiaute): bool
    {
        return $this->idDoModulo($modulo, $leiaute, true) > 0;
    }

    /**
     * @param array<string, mixed> $parametros
     * @param array{int, string} $titulo "Mostrar título" e nota
     */
    private function criarModuloDaAgenda(string $nome, int $ordem, array $parametros, array $titulo): void
    {
        $chave = ['module' => 'mod_centro_agenda', 'position' => self::POSICAO_INICIAL, 'title' => $nome];
        $this->garantir($this->modelo('com_modules', 'Module'), $chave, [
            'title' => $nome,
            'note' => $titulo[1],
            'ordering' => $ordem,
            'module' => 'mod_centro_agenda',
            'position' => self::POSICAO_INICIAL,
            'client_id' => 0,
            'published' => 1,
            'showtitle' => $titulo[0],
            'access' => self::ACESSO_PUBLICO,
            'language' => '*',
            'assignment' => 0,
            'assigned' => [],
            'params' => $parametros,
        ]);
    }

    /** O módulo do site pelo tipo e pelo leiaute, fora da lixeira; na posição "inicio" ou fora dela. */
    private function idDoModulo(string $modulo, string $leiaute, bool $naInicial): int
    {
        foreach ($this->modulosDoTipo($modulo) as $linha) {
            $mesmoLeiaute = (new Registry($linha->params))->get('layout') === $leiaute;
            if ($mesmoLeiaute && ($linha->position === self::POSICAO_INICIAL) === $naInicial) {
                return (int) $linha->id;
            }
        }

        return 0;
    }

    /** @return list<\stdClass> */
    private function modulosDoTipo(string $modulo): array
    {
        $banco = Factory::getContainer()->get(DatabaseInterface::class);
        $consulta = $banco->getQuery(true)
            ->select($banco->quoteName(['id', 'position', 'params']))
            ->from($banco->quoteName('#__modules'))
            ->where('client_id = 0 AND published <> -2')
            ->where($banco->quoteName('module') . ' = ' . $banco->quote($modulo))
            ->order('id');

        return $banco->setQuery($consulta)->loadObjectList();
    }

    /** @return list<int> */
    private function modulosNaInicial(): array
    {
        $banco = Factory::getContainer()->get(DatabaseInterface::class);
        $consulta = $banco->getQuery(true)
            ->select('id')
            ->from($banco->quoteName('#__modules'))
            ->where('client_id = 0 AND published <> -2')
            ->where($banco->quoteName('position') . ' = ' . $banco->quote(self::POSICAO_INICIAL));

        return array_map('intval', $banco->setQuery($consulta)->loadColumn());
    }
}
