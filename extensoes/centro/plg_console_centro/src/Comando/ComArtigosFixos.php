<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Joomla\CMS\Factory;
use Joomla\Component\Content\Administrator\Model\ArticleModel;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * Artigos fixos da página inicial (telas 26 e 27), com os valores iniciais da especificação (6.4 e 6.5). Nascem
 * uma vez: depois, o conteúdo é da administração, e rodar o centro:configurar de novo não o muda.
 */
trait ComArtigosFixos
{
    private const TEXTO_PARTICIPE = '<p>Tem uma visita para marcar ou uma pauta para a Conecta News? '
        . 'Mande pelo site e a administração cuida do resto.</p>';
    private const TEXTO_RODAPE = '<p>Centro de Tecnologia da Firjan SENAI SESI. Rua Fernando de Souza Barros, 120, '
        . 'Parque Tecnológico da UFRJ, Ilha do Fundão.</p>';

    /** Valor, rótulo, fonte e data da fonte (6.4, tela 26). */
    private const NUMEROS = [
        ['682', 'colaboradores', 'Painel interno de pessoas', '05/2026'],
        ['106', 'bolsistas de pesquisa', 'Painel interno de pessoas', '05/2026'],
        ['+12 mil', 'm² de laboratórios', 'Painel de infraestrutura', '04/2026'],
        ['+100', 'projetos na carteira', 'Painel de projetos', '04/2026'],
    ];

    /** Nome, tipo e competências (6.5, tela 27). As competências são provisórias, a revisar com a administração. */
    private const UNIDADES = [
        ['Instituto SENAI de Inovação em Química Verde e Biossintéticos', 'Instituto SENAI',
            'Bioprocessos e química de renováveis'],
        ['Instituto SENAI de Inovação em Fibras e Integridade de Materiais', 'Instituto SENAI',
            'Fibras, compósitos e ensaios de materiais'],
        ['Instituto SENAI de Inovação em Sistemas Virtuais de Produção', 'Instituto SENAI',
            'Simulação, gêmeos digitais e realidade estendida'],
        ['Centro de Inovação SESI em Saúde Ocupacional', 'Centro SESI', 'Ergonomia e saúde no trabalho'],
    ];

    private function criarArtigosFixos(): void
    {
        $this->criarArtigoFixo('A unidade em números', 'blocos-da-pagina-inicial/numeros', 'numeros', [
            ['numero-valor', 'numero-rotulo', 'numero-fonte', 'numero-data'],
            self::NUMEROS,
        ]);
        $this->criarArtigoFixo('Quem está no prédio', 'blocos-da-pagina-inicial/quem-esta-no-predio', 'unidades', [
            ['unidade-nome', 'unidade-tipo', 'unidade-competencias'],
            self::UNIDADES,
        ]);
    }

    /** @param array{list<string>, list<list<string>>} $linhas nomes dos campos filhos e valores de cada linha */
    private function criarArtigoFixo(string $titulo, string $caminho, string $subformulario, array $linhas): void
    {
        $categoria = $this->categoria($caminho);
        $artigos = $this->modelo('com_content', 'Article');
        if (!$artigos instanceof ArticleModel) {
            throw new RuntimeException('Modelo de artigos não encontrado.');
        }
        if ($artigos->getTable()->load(['catid' => $categoria])) {
            return;
        }
        // Com o fluxo ligado, salvar artigo carrega o formulário, que no console precisa desta constante.
        if (!\defined('JPATH_COMPONENT')) {
            \define('JPATH_COMPONENT', JPATH_ADMINISTRATOR . '/components/com_content');
        }
        $agora = Factory::getDate()->toSql();
        $dados = ['id' => 0, 'title' => $titulo, 'catid' => $categoria, 'articletext' => '', 'language' => '*'];
        if (!$artigos->save($dados + ['publish_up' => $agora])) {
            throw new RuntimeException("Falha ao criar \"{$titulo}\": " . $artigos->getError());
        }
        $id = (int) $artigos->getState('article.id');
        $this->gravarSubformulario($subformulario, $id, $linhas);
        // No console, o plugin "Fluxo de trabalho - Publicação" só deixa mudar o estado dos IDs liberados.
        $this->aplicacao()->set('plgWorkflowPublishing.com_content.article', [$id]);
        $ids = [$id];
        $artigos->publish($ids, 1);
    }

    /**
     * O subformulário grava as linhas como JSON, com os campos filhos pela chave "field<ID>".
     *
     * @param array{list<string>, list<list<string>>} $linhas
     */
    private function gravarSubformulario(string $nome, int $artigo, array $linhas): void
    {
        [$filhos, $valores] = $linhas;
        $chaves = array_map(fn (string $filho): string => 'field' . $this->idDoCampoPeloNome($filho), $filhos);
        $json = [];
        foreach ($valores as $posicao => $valor) {
            $json['row' . $posicao] = array_combine($chaves, $valor);
        }
        $linha = (object) [
            'field_id' => $this->idDoCampoPeloNome($nome),
            'item_id' => (string) $artigo,
            'value' => (string) json_encode($json, JSON_UNESCAPED_UNICODE),
        ];
        $this->banco->insertObject('#__fields_values', $linha);
    }
}
