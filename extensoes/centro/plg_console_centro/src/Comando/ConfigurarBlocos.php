<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

\defined('_JEXEC') or die;

/**
 * Parte do centro:configurar da tarefa 11: os blocos editáveis da página inicial (especificação, 6.4 a 6.7):
 * números e unidades em artigos fixos com subformulário nativo, Participe e rodapé.
 */
trait ConfigurarBlocos
{
    use ComArtigosFixos;

    /** Subformulário: [nome, título, campos filhos [nome, título, tipo, opções]]. */
    private const SUBFORMULARIOS = [
        'numeros' => ['numeros', 'Números', [
            ['numero-valor', 'Valor', 'text', []],
            ['numero-rotulo', 'Rótulo', 'text', []],
        ]],
    ];

    private function configurarBlocos(): void
    {
        foreach (self::SUBFORMULARIOS as $categoria => [$nome, $titulo, $filhos]) {
            $caminho = 'blocos-da-pagina-inicial/' . $categoria;
            $this->garantirSubformulario($nome, $titulo, $filhos, [$this->categoria($caminho)]);
        }
        $this->criarArtigosFixos();
        $this->garantirUnidadesIniciais();
        $this->criarModulosDosBlocos();
        $this->levarBlocosParaInicial();
    }

    /**
     * @param list<array{string, string, string, list<string>}> $filhos
     * @param list<int> $categorias
     */
    private function garantirSubformulario(string $nome, string $titulo, array $filhos, array $categorias): void
    {
        $opcoes = [];
        foreach ($filhos as $posicao => [$filho, $rotulo, $tipo, $lista]) {
            $this->garantirCampo('com_content.article', $filho, $rotulo, [
                'type' => $tipo,
                'fieldparams' => $lista === [] ? [] : ['options' => $this->opcoesDeLista($lista)],
                'params' => ['only_use_in_subform' => 1],
                'assigned_cat_ids' => $categorias,
            ]);
            $opcoes['option' . $posicao] = ['customfield' => $this->idDoCampoPeloNome($filho), 'render_values' => 1];
        }
        $this->garantirCampo('com_content.article', $nome, $titulo, [
            'type' => 'subform',
            'fieldparams' => ['repeat' => 1, 'options' => $opcoes],
            'assigned_cat_ids' => $categorias,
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
        $this->garantirModulo('Unidade', 'mod_articles', 'numeros', [
            'catid' => [$this->categoria('blocos-da-pagina-inicial/numeros')],
            'count' => 1,
            'layout' => 'centro:numeros',
        ]);
        // Contatos vem das listas do painel (chamado 33); o módulo antigo, de artigo fixo, sai. Os títulos dos
        // módulos seguem os blocos da página inicial (RN-142).
        $this->retirarModulo('mod_articles', 'predio');
        $this->garantirModulo('Contatos', 'mod_custom', 'predio', ['layout' => 'centro:predio'], '');
        $participe = ['layout' => 'centro:participe'];
        $this->garantirModulo('Pedidos', 'mod_custom', 'participe', $participe, self::TEXTO_PARTICIPE);
        $this->garantirModulo('Rodapé', 'mod_custom', 'rodape', [], self::TEXTO_RODAPE);
    }

    private function retirarModulo(string $modulo, string $posicao): void
    {
        $tabela = $this->modelo('com_modules', 'Module')->getTable();
        if ($tabela->load(['module' => $modulo, 'position' => $posicao]) && (int) $tabela->get('published') !== -2) {
            $tabela->set('published', -2);
            $tabela->store();
        }
    }

    /** @param array<string, mixed> $parametros */
    private function garantirModulo(
        string $titulo,
        string $modulo,
        string $posicao,
        array $parametros,
        ?string $conteudo = null
    ): void {
        if ($this->jaNaInicial($modulo, (string) ($parametros['layout'] ?? ''))) {
            return;
        }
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
