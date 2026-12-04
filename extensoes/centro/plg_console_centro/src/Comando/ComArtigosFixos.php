<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Firjan\Component\Centro\Administrator\Dominio\Predio\TipoDeUnidade;
use Firjan\Component\Centro\Administrator\Infra\Predio\RepositorioDoPredioJoomla;
use Joomla\CMS\Factory;
use Joomla\Component\Content\Administrator\Model\ArticleModel;
use Joomla\Database\DatabaseInterface;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * Artigos fixos da página inicial (telas 26 e 27), com os valores iniciais da especificação (6.4 e 6.5). Nascem
 * uma vez: depois, o conteúdo é da administração, e rodar o centro:configurar de novo não o muda.
 */
trait ComArtigosFixos
{
    private const TEXTO_PARTICIPE = '<p>Tem uma visita para marcar ou uma notícia para a Conecta News? '
        . 'Mande pelo site e a administração cuida do resto.</p>';
    private const TEXTO_RODAPE = '<p>Centro de Tecnologia da Firjan SENAI SESI. Rua Fernando de Souza Barros, 120, '
        . 'Parque Tecnológico da UFRJ, Ilha do Fundão.</p>';

    /** Valor e rótulo (6.4, tela 26). */
    private const NUMEROS = [
        ['682', 'colaboradores'],
        ['106', 'bolsistas de pesquisa'],
        ['+12 mil', 'm² de laboratórios'],
        ['+100', 'projetos na carteira'],
    ];

    /**
     * Unidades iniciais de "Quem está no prédio" (6.5, RN-42): nome, tipo e competências. As competências são
     * provisórias, a revisar com a administração.
     */
    private const UNIDADES = [
        ['Instituto SENAI de Inovação em Química Verde e Biossintéticos', TipoDeUnidade::InstitutoSenai->value,
            'Bioprocessos e química de renováveis'],
        ['Instituto SENAI de Inovação em Fibras e Integridade de Materiais', TipoDeUnidade::InstitutoSenai->value,
            'Fibras, compósitos e ensaios de materiais'],
        ['Instituto SENAI de Inovação em Sistemas Virtuais de Produção', TipoDeUnidade::InstitutoSenai->value,
            'Simulação, gêmeos digitais e realidade estendida'],
        ['Centro de Inovação SESI em Saúde Ocupacional', TipoDeUnidade::CentroSesi->value,
            'Ergonomia e saúde no trabalho'],
    ];

    private function criarArtigosFixos(): void
    {
        $this->criarArtigoFixo('A unidade em números', 'blocos-da-pagina-inicial/numeros', 'numeros', [
            ['numero-valor', 'numero-rotulo'],
            self::NUMEROS,
        ]);
    }

    /** As unidades só nascem com a tabela vazia; depois, são da administração (chamado 33). */
    private function garantirUnidadesIniciais(): void
    {
        $banco = Factory::getContainer()->get(DatabaseInterface::class);
        $tabela = RepositorioDoPredioJoomla::UNIDADES;
        $contagem = $banco->getQuery(true)->select('COUNT(*)')->from($banco->quoteName($tabela));
        if ((int) $banco->setQuery($contagem)->loadResult() > 0) {
            return;
        }
        foreach (self::UNIDADES as $ordem => [$nome, $tipo, $competencias]) {
            $linha = (object) [
                'nome' => $nome,
                'tipo' => $tipo,
                'competencias' => $competencias,
                'ordem' => $ordem + 1,
                'publicada' => 1,
            ];
            $banco->insertObject($tabela, $linha);
        }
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
