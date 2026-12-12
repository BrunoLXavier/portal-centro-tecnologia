<?php

/**
 * Tela 31: uma notícia enviada, com "Transformar em notícia" e "Descartar" (RN-30, RN-39). RN-168: em duas colunas,
 * com a decisão à direita.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Helper\DadoPessoal;
use Firjan\Component\Centro\Administrator\Helper\Ficha;
use Firjan\Component\Centro\Administrator\Helper\NomesDaFicha;
use Firjan\Component\Centro\Administrator\Helper\OutrosDaFicha;
use Firjan\Component\Centro\Administrator\Model\NoticiaenviadaModel;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Noticiaenviada\HtmlView $this */

$item = $this->item;
$conta = Text::_((int) $item->conta_id > 0 ? 'COM_CENTRO_NOTICIA_COM_CONTA' : 'COM_CENTRO_NOTICIA_SEM_CONTA');
$autorizacao = ['sem-pessoas' => 'COM_CENTRO_NOTICIA_SEM_PESSOAS', 'autorizada' => 'COM_CENTRO_NOTICIA_AUTORIZADA'];
// RF-78: o texto do "Outro" de cada lista vai junto do campo.
$outros = OutrosDaFicha::de('noticia', (int) $item->id);
// RN-119: o nome atual de cada campo; o desligado que o envio preencheu vem com a marca.
$quemPede = [
    'solicitante' => ['COM_CENTRO_SOLICITANTE', DadoPessoal::comResto(
        $this->escape((string) $item->nome),
        $outros->junto('cargo_id', $this->escape(implode(', ', array_filter([(string) $item->unidade,
            (string) $item->cargo]))))
    ) . ', ' . DadoPessoal::marcar($this->escape(implode(', ', array_filter([$item->email,
        (string) $item->telefone])))) . ' (' . $conta . ')'],
];
$linhas = [
    'sobre' => ['COM_CENTRO_ENVIADA_SOBRE', Text::_('COM_CENTRO_ENVIADA_SOBRE_' . strtoupper((string) $item->sobre))],
    'titulo' => ['COM_CENTRO_NOTICIA_TITULO_COLUNA', $this->escape($item->titulo)],
    'texto' => ['COM_CENTRO_NOTICIA_TEXTO', nl2br($this->escape($item->texto))],
    'categoria_id' => ['COM_CENTRO_NOTICIA_CATEGORIA_SUGERIDA', $this->escape((string) $item->categoria)],
    'edicao' => ['COM_CENTRO_NOTICIA_EDICAO_COLUNA', $this->escape((string) ($item->edicao ?? ''))],
    'secao' => ['COM_CENTRO_NOTICIA_SECAO_COLUNA', $this->escape((string) ($item->secao ?? ''))],
    'botao_texto' => ['COM_CENTRO_NOTICIA_BOTAO_COLUNA', $this->escape(
        implode(', ', array_filter([(string) $item->botao_texto, (string) $item->botao_endereco]))
    )],
];
// RN-53: a atividade fora do prédio, com o rótulo do nome pelo tipo.
$atividade = $this->atividade;
if ($atividade !== null) {
    $evento = $atividade->tipo === 'evento';
    $linhas += [
        'atividade_tipo' => ['COM_CENTRO_ENVIADA_ATIVIDADE_TIPO', Text::_(
            $evento ? 'COM_CENTRO_ENVIADA_ATIVIDADE_EVENTO' : 'COM_CENTRO_ENVIADA_ATIVIDADE_VISITA'
        )],
        'atividade_data' => [
            'COM_CENTRO_ENVIADA_ATIVIDADE_DATA',
            HTMLHelper::_('date', $atividade->data . ' 12:00', 'd/m/Y', 'UTC'),
        ],
        'atividade_nome' => [
            $evento ? 'COM_CENTRO_ENVIADA_ATIVIDADE_EVENTO_NOME' : 'COM_CENTRO_ENVIADA_ATIVIDADE_INSTITUICAO',
            $this->escape($atividade->nome),
        ],
        'atividade_formato_id' => [
            'COM_CENTRO_ENVIADA_ATIVIDADE_FORMATO',
            $outros->junto('atividade_formato_id', $this->escape((string) $atividade->formato)),
        ],
        'atividade_participacao_id' => [
            'COM_CENTRO_ENVIADA_ATIVIDADE_PARTICIPACAO',
            $outros->junto('atividade_participacao_id', $this->escape((string) $atividade->participacao)),
        ],
        'atividade_contatos' => ['COM_CENTRO_ENVIADA_ATIVIDADE_CONTATOS', (string) (int) $atividade->contatos],
        'atividade_empresas' => [
            'COM_CENTRO_ENVIADA_ATIVIDADE_EMPRESAS',
            nl2br($this->escape((string) $atividade->empresas)),
        ],
    ];
}
$nomes = NomesDaFicha::de('noticia');
$linhas = $nomes->linhas($linhas);
$maisFotos = NoticiaenviadaModel::maisFotos($item);
$foto = $item->foto === '' ? '' : '<img src="' . Uri::root() . $this->escape($item->foto) . '" alt=""'
    . ' class="d-block mb-1 centro-ficha__foto">"' . $this->escape($item->foto_descricao) . '"; '
    . Text::_($autorizacao[$item->autorizacao] ?? 'JNONE');
$outras = implode('', array_map(fn (array $outra): string => '<figure class="centro-ficha__miniatura"><img src="'
    . Uri::root() . $this->escape($outra['foto']) . '" alt="" class="d-block w-100"><figcaption class="small">'
    . $this->escape($outra['descricao']) . '; ' . Text::_($autorizacao[$outra['autorizacao']] ?? 'JNONE')
    . '</figcaption></figure>', $maisFotos));
$anexos = [
    [$nomes->rotulo('fotos', 'COM_CENTRO_NOTICIA_FOTO_COLUNA'), $foto],
    [Text::_('COM_CENTRO_NOTICIA_MAIS_FOTOS_COLUNA'), $outras === '' ? '' : '<div class="d-flex flex-wrap gap-2">'
        . $outras . '</div>'],
];
// A decisão: Transformar em notícia e Descartar com o motivo; depois dela, a situação.
$decisao = $this->loadTemplate('decisao');

echo '<p class="centro-subtitulo">' . Text::sprintf(
    'COM_CENTRO_NOTICIA_SUB_ENVIADA',
    DadoPessoal::marcar($this->escape((string) $item->nome)),
    $this->escape(NoticiaenviadaModel::quando((string) $item->criada_em))
) . '</p>';
echo Ficha::desenhar(
    [
        [Text::_('COM_CENTRO_GRUPO_QUEM_PEDE'), $nomes->linhas($quemPede)],
        [Text::_('COM_CENTRO_GRUPO_PEDIDO'), $linhas],
        [Text::_('COM_CENTRO_GRUPO_ANEXOS'), $anexos],
    ],
    $decisao,
    Ficha::tempo((object) ['criado_em' => $item->criada_em], '')
);
