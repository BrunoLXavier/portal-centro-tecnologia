<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

\defined('_JEXEC') or die;

/**
 * Parte do centro:configurar da tarefa 11: os blocos editáveis da página inicial (especificação, 6.4 a 6.7):
 * números e unidades em artigos fixos com subformulário nativo, cases, Participe e rodapé.
 */
trait ConfigurarBlocos
{
    use ComArtigosFixos;

    /** Subformulário: [nome, título, campos filhos [nome, título, tipo, opções]]. */
    private const SUBFORMULARIOS = [
        'numeros' => ['numeros', 'Números', [
            ['numero-valor', 'Valor', 'text', []],
            ['numero-rotulo', 'Rótulo', 'text', []],
            ['numero-fonte', 'Fonte', 'text', []],
            ['numero-data', 'Data da fonte', 'text', []],
        ]],
        'quem-esta-no-predio' => ['unidades', 'Unidades', [
            ['unidade-nome', 'Nome', 'text', []],
            ['unidade-tipo', 'Tipo de unidade', 'list', ['Instituto SENAI', 'Centro SESI']],
            ['unidade-competencias', 'Competências (uma linha)', 'text', []],
        ]],
    ];

    private function configurarBlocos(): void
    {
        foreach (self::SUBFORMULARIOS as $categoria => [$nome, $titulo, $filhos]) {
            $caminho = 'blocos-da-pagina-inicial/' . $categoria;
            $this->garantirSubformulario($nome, $titulo, $filhos, $this->categoria($caminho));
        }
        $this->garantirCampo('com_content.article', 'nivel-trl', 'Nível de maturidade alcançado', [
            'type' => 'list',
            'description' => 'No site aparece como texto: "Siderurgia, TRL 7".',
            'fieldparams' => ['options' => $this->opcoesDeLista(array_map(
                static fn (int $nivel): string => "TRL {$nivel}",
                range(1, 9)
            ))],
            'assigned_cat_ids' => [$this->categoria('cases')],
        ]);
        $this->criarArtigosFixos();
        $this->criarModulosDosBlocos();
    }

    /** @param list<array{string, string, string, list<string>}> $filhos */
    private function garantirSubformulario(string $nome, string $titulo, array $filhos, int $categoria): void
    {
        $opcoes = [];
        foreach ($filhos as $posicao => [$filho, $rotulo, $tipo, $lista]) {
            $this->garantirCampo('com_content.article', $filho, $rotulo, [
                'type' => $tipo,
                'fieldparams' => $lista === [] ? [] : ['options' => $this->opcoesDeLista($lista)],
                'params' => ['only_use_in_subform' => 1],
                'assigned_cat_ids' => [$categoria],
            ]);
            $opcoes['option' . $posicao] = ['customfield' => $this->idDoCampoPeloNome($filho), 'render_values' => 1];
        }
        $this->garantirCampo('com_content.article', $nome, $titulo, [
            'type' => 'subform',
            'fieldparams' => ['repeat' => 1, 'options' => $opcoes],
            'assigned_cat_ids' => [$categoria],
        ]);
    }

    /**
     * @param list<string> $nomes
     * @return array<string, array{name: string, value: string}>
     */
    private function opcoesDeLista(array $nomes): array
    {
        $opcoes = [];
        foreach ($nomes as $posicao => $nome) {
            $opcoes['options' . $posicao] = ['name' => $nome, 'value' => $nome];
        }

        return $opcoes;
    }

    private function criarModulosDosBlocos(): void
    {
        $this->garantirModulo('A unidade em números', 'mod_articles', 'numeros', [
            'catid' => [$this->categoria('blocos-da-pagina-inicial/numeros')],
            'count' => 1,
            'layout' => 'centro:numeros',
        ]);
        $this->garantirModulo('Quem está no prédio', 'mod_articles', 'predio', [
            'catid' => [$this->categoria('blocos-da-pagina-inicial/quem-esta-no-predio')],
            'count' => 1,
            'layout' => 'centro:predio',
        ]);
        $this->garantirModulo('Projetos da casa', 'mod_articles', 'projetos', [
            'catid' => [$this->categoria('cases')],
            'count' => 3,
            'article_ordering' => 'a.publish_up',
            'article_ordering_direction' => 'DESC',
            'layout' => 'centro:cases',
        ]);
        $participe = ['layout' => 'centro:participe'];
        $this->garantirModulo('Participe', 'mod_custom', 'participe', $participe, self::TEXTO_PARTICIPE);
        $this->garantirModulo('Rodapé', 'mod_custom', 'rodape', [], self::TEXTO_RODAPE);
    }

    /** @param array<string, mixed> $parametros */
    private function garantirModulo(
        string $titulo,
        string $modulo,
        string $posicao,
        array $parametros,
        ?string $conteudo = null
    ): void {
        $modulos = $this->modelo('com_modules', 'Module');
        $chave = ['module' => $modulo, 'position' => $posicao];
        $existe = $modulos->getTable()->load($chave);
        $dados = [
            'title' => $titulo,
            'module' => $modulo,
            'position' => $posicao,
            'client_id' => 0,
            'published' => 1,
            'showtitle' => 0,
            'access' => self::ACESSO_PUBLICO,
            'language' => '*',
            'assignment' => 0,
            'assigned' => [],
            'params' => $parametros,
        ];
        // O texto dos módulos é da administração: só nasce com o padrão, nunca é sobrescrito.
        if ($conteudo !== null && !$existe) {
            $dados['content'] = $conteudo;
        }
        $this->garantir($modulos, $chave, $dados);
    }

    private function idDoCampoPeloNome(string $nome): int
    {
        $campo = $this->modelo('com_fields', 'Field')->getTable();
        $campo->load(['context' => 'com_content.article', 'name' => $nome]);

        return (int) $campo->get('id');
    }
}
