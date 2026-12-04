<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Joomla\CMS\Table\Extension;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * Parte do centro:configurar da tarefa 3: conteúdo inicial das listas (especificação, 6.0) e os campos
 * personalizados que usam essas listas.
 */
trait ConfigurarListas
{
    use ComListasDeOpcoes;

    /** @var array<string, list<array{string, ?string}>> */
    private static array $listasIniciais = [
        'Salas' => [
            ['Sala do Conselho', '5º andar'],
            ['Sala Conecta', '5º andar'],
            ['Sala GRT', null],
            ['Inovateca', null],
        ],
        // As unidades do prédio, nos nomes que o Bruno passou (chamado 23).
        'UnidadesSolicitantes' => [
            ['Instituto de Química Verde e Biossintéticos', null],
            ['Instituto de Fibras e Integridade de Materiais', null],
            ['Instituto de Sistemas Virtuais de Produção', null],
            ['Centro de Inovação em Saúde Ocupacional', null],
        ],
        'ObjetivosVisita' => [
            ['Visitar e conhecer a infraestrutura e as competências', null],
            ['Reunião de projeto', null],
            ['Reunião de prospecção', null],
            ['Workshop', null],
        ],
    ];

    private function configurarListas(): void
    {
        $this->garantirOpcoes(self::$listasIniciais);
        $this->ligarPluginDeCampos();
        $this->ajustarParametros('com_users', ['custom_fields_enable' => 1]);
        $this->criarCamposPersonalizados();
    }

    private function ligarPluginDeCampos(): void
    {
        $plugin = $this->extensao(['type' => 'plugin', 'folder' => 'fields', 'element' => 'centro']);
        $plugin->enabled = 1;
        $this->gravar($plugin);
    }

    /** Tela 29 (cargo no perfil), tela 28 (setor e liberação do case) e tela 24 (motivo de não publicação). */
    private function criarCamposPersonalizados(): void
    {
        $cases = [$this->categoria('cases')];
        $this->garantirCampo('com_users.user', 'cargo', 'Cargo', [
            'type' => 'listacentro',
            'fieldparams' => ['lista' => 'Cargos'],
        ]);
        $this->garantirCampo('com_content.article', 'setor', 'Setor', [
            'type' => 'listacentro',
            'fieldparams' => ['lista' => 'SetoresCases'],
            'assigned_cat_ids' => $cases,
        ]);
        $this->garantirCampo('com_content.article', 'liberado-divulgacao', 'Liberado para divulgação interna', [
            'type' => 'radio',
            'default_value' => '0',
            'fieldparams' => ['options' => [
                'options0' => ['name' => 'Não', 'value' => '0'],
                'options1' => ['name' => 'Sim', 'value' => '1'],
            ]],
            'assigned_cat_ids' => $cases,
        ]);
        $this->garantirCampo('com_content.article', 'motivo-nao-publicacao', 'Motivo de não publicação', [
            'type' => 'listacentro',
            'fieldparams' => ['lista' => 'MotivosNaoPublicacao'],
            // Só a administração escolhe; o autor vê o motivo em "Meus envios" (RN-32).
            'params' => ['show_on' => 2],
            'assigned_cat_ids' => $this->categoriaEFilhas('noticias'),
        ]);
    }

    /** @param array<string, mixed> $dados */
    private function garantirCampo(string $contexto, string $nome, string $titulo, array $dados): void
    {
        $this->garantir($this->modelo('com_fields', 'Field'), ['context' => $contexto, 'name' => $nome], $dados + [
            'context' => $contexto,
            'name' => $nome,
            'title' => $titulo,
            'label' => $titulo,
            'group_id' => 0,
            'state' => 1,
            'access' => 1,
            'language' => '*',
            'description' => '',
            'default_value' => '',
            'required' => 0,
            'params' => [],
        ]);
    }

    private function categoria(string $caminho): int
    {
        $ids = $this->categoriaEFilhas($caminho);
        if ($ids === []) {
            throw new RuntimeException("Categoria não encontrada: {$caminho}");
        }

        return $ids[0];
    }

    /** @return list<int> a categoria do caminho primeiro, depois as filhas */
    private function categoriaEFilhas(string $caminho): array
    {
        $banco = $this->banco;
        $filhas = $caminho . '/%';
        $consulta = $banco->getQuery(true)
            ->select('id')
            ->from($banco->quoteName('#__categories'))
            ->where("extension = 'com_content'")
            ->where('(path = :caminho OR path LIKE :filhas)')
            ->bind(':caminho', $caminho, ParameterType::STRING)
            ->bind(':filhas', $filhas, ParameterType::STRING)
            ->order('lft');

        return array_map('intval', $banco->setQuery($consulta)->loadColumn());
    }
}
