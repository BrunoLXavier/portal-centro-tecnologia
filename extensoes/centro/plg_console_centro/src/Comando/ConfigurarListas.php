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
        // A explicação de cada objetivo aparece no pedido; provisória, a revisar com a administração (chamado 64).
        'ObjetivosVisita' => [
            [
                'Visitar e conhecer a infraestrutura e as competências',
                'Apresentação da casa e passeio pelos laboratórios.',
            ],
            ['Reunião de projeto', 'Acompanhamento de um projeto em andamento com o cliente ou o parceiro.'],
            ['Reunião de prospecção', 'Conversa com quem pode virar cliente ou parceiro.'],
            ['Workshop', 'Atividade prática com um grupo, conduzida por uma equipe da casa.'],
        ],
        // As seções do e-mail da Conecta News, na ordem da edição (chamado 68).
        'SecoesConecta' => [
            ['Projeto do mês', null],
            ['Além do Crachá', null],
            ['Conheça o pesquisador', null],
            ['Intercâmbio tecnológico', null],
            ['Movimentou as redes', null],
            ['Radar de negócios', null],
            ['Fomento', null],
            ['Vai ter parabéns!', null],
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

    /** Tela 29 (cargo no perfil) e tela 24 (motivo de não publicação). */
    private function criarCamposPersonalizados(): void
    {
        $this->garantirCampo('com_users.user', 'cargo', 'Cargo', [
            'type' => 'listacentro',
            'fieldparams' => ['lista' => 'Cargos'],
        ]);
        // RN-95 (achado 90): a unidade da conta, que os formulários trazem marcada; "Outra" abre o texto.
        $this->garantirCampo('com_users.user', 'unidade', 'Unidade', [
            'type' => 'unidadedopredio',
            'fieldparams' => ['outra' => 'true'],
        ]);
        $this->garantirCampo('com_users.user', 'unidade-outra', 'Qual unidade?', [
            'type' => 'text',
            'fieldparams' => ['maxlength' => 150],
            'params' => ['showon' => 'unidade:outra'],
        ]);
        // RN-144: a coordenação da equipe, entre as da unidade do perfil; vem marcada no Pedido administrativo.
        $this->garantirCampo('com_users.user', 'coordenacao', 'Coordenação', ['type' => 'coordenacaodopredio']);
        // RN-131: opcional; vem preenchido no Solicitante dos formulários.
        $this->garantirCampo('com_users.user', 'telefone', 'Telefone', ['type' => 'telefone']);
        $this->garantirCampo('com_content.article', 'motivo-nao-publicacao', 'Motivo de não publicação', [
            'type' => 'listacentro',
            'fieldparams' => ['lista' => 'MotivosNaoPublicacao'],
            // Só a administração escolhe; o autor vê o motivo em "Minhas notícias" (RN-32).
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
