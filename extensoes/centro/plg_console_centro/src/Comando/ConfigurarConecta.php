<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Firjan\Component\Centro\Administrator\Infra\Noticias\ExtrasDaNoticia;

\defined('_JEXEC') or die;

/**
 * Parte do centro:configurar da tarefa 10: a edição é um artigo da categoria Conecta News com o mês da edição;
 * a notícia aponta para a sua edição; a tela da edição lista as notícias marcadas (RN-34, RN-35, RF-31).
 */
trait ConfigurarConecta
{
    private function configurarConecta(): void
    {
        $conecta = [$this->categoria('conecta-news')];
        $this->garantirCampo('com_content.article', 'mes-da-edicao', 'Mês da edição', [
            'type' => 'calendar',
            'fieldparams' => ['showtime' => 0],
            'description' => 'A página da edição lista as notícias publicadas marcadas com esta edição.',
            'assigned_cat_ids' => $conecta,
        ]);
        $this->garantirCampo('com_content.article', 'edicao-conecta', 'Edição da Conecta News', [
            'type' => 'edicaoconecta',
            'description' => 'Vazio: a notícia não entra em nenhuma edição.',
            'assigned_cat_ids' => $this->categoriaEFilhas('noticias'),
        ]);
        $this->garantirCampo('com_content.article', 'noticias-da-edicao', 'Notícias da edição', [
            'type' => 'noticiasdaedicao',
            'params' => ['show_on' => self::SO_NO_PAINEL],
            'assigned_cat_ids' => $conecta,
        ]);
        $this->configurarCamposDaEdicao($this->categoriaEFilhas('noticias'));
        // Dá às edições um endereço próprio (/conecta-news/...), em vez do genérico do componente.
        $this->garantirItemDeMenu(
            'Conecta News',
            'conecta-news',
            'index.php?option=com_content&view=category&id=' . $conecta[0],
            ['params' => ['orderby_sec' => 'rdate']]
        );
    }

    /**
     * Chamado 68 (RN-34, RN-44): seção da Conecta News, mais fotos com descrição e botão, como no envio pelo site.
     *
     * @param list<int> $noticias
     */
    private function configurarCamposDaEdicao(array $noticias): void
    {
        $this->garantirCampo('com_content.article', ExtrasDaNoticia::CAMPO_SECAO, 'Seção da Conecta News', [
            'type' => 'listacentro',
            'fieldparams' => ['lista' => 'SecoesConecta'],
            'description' => 'A seção em que a notícia aparece na página da edição.',
            'assigned_cat_ids' => $noticias,
        ]);
        $this->garantirSubformulario(ExtrasDaNoticia::CAMPO_FOTOS, 'Mais fotos', [
            [ExtrasDaNoticia::CAMPO_FOTO, 'Foto', 'media', []],
            [ExtrasDaNoticia::CAMPO_DESCRICAO, 'Descrição da foto', 'text', []],
        ], $noticias);
        $this->garantirCampo('com_content.article', ExtrasDaNoticia::CAMPO_BOTAO_TEXTO, 'Texto do botão', [
            'type' => 'text',
            'description' => 'Opcional. Aparece no fim da notícia, como "Inscrições aqui".',
            'assigned_cat_ids' => $noticias,
        ]);
        $this->garantirCampo('com_content.article', ExtrasDaNoticia::CAMPO_BOTAO_ENDERECO, 'Endereço do botão', [
            'type' => 'url',
            'description' => 'Para onde o botão leva, começando por https://.',
            'assigned_cat_ids' => $noticias,
        ]);
    }
}
