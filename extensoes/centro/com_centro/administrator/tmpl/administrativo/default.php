<?php

/**
 * RF-60, RN-109 e RN-110 (tela 10 do mockup da fase 5): o Solicitante, as respostas do caminho e os anexos, que
 * baixam com o nome "Adm-nº-campo-ordem"; e a mudança de estado, com o texto que quem pediu lê. RN-168: em duas
 * colunas, um grupo por bloco do caminho e as correções na linha do tempo.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\EstadoAdministrativo;
use Firjan\Component\Centro\Administrator\Helper\DadoPessoal;
use Firjan\Component\Centro\Administrator\Helper\Ficha;
use Firjan\Component\Centro\Administrator\Helper\OutrosDaFicha;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Administrativo\HtmlView $this */

$item = $this->item;
$estado = static fn (string $valor): string => Text::_('COM_CENTRO_ADMINISTRATIVO_ESTADO_' . strtoupper($valor));
// RF-78: o texto do "Outro" do cargo vai junto do Solicitante.
$solicitante = DadoPessoal::comResto(
    $this->escape((string) $item->nome),
    OutrosDaFicha::de('administrativo', (int) $item->id)->junto('cargo_id', $this->escape(
        implode(', ', array_filter([(string) $item->unidade, (string) $item->cargo]))
    ))
);
$contato = DadoPessoal::marcar($this->escape(implode(' · ', array_filter([(string) $item->email,
    (string) $item->telefone]))));
$conta = Text::_((int) $item->conta_id > 0 ? 'COM_CENTRO_NOTICIA_COM_CONTA' : 'COM_CENTRO_NOTICIA_SEM_CONTA');
// RN-147: o nome do documento antes de cada arquivo.
$anexos = array_map(
    fn ($anexo): string => '<span class="text-muted">' . ($this->documentos[$anexo->campo] ?? '') . ':</span> '
        . '<a href="' . Route::_('index.php?option=com_centro&task=administrativo.anexo&id='
        . $anexo->id . '&' . Session::getFormToken() . '=1') . '">' . $this->escape($anexo->nomeOriginal) . '</a>'
        . ($anexo->rodada > 0 ? ' <span class="badge text-bg-info">' . Text::_('COM_CENTRO_ADMINISTRATIVO_CORRECAO')
        . '</span>' : ''),
    $this->anexos
);
$quemPede = [[
    Text::_('COM_CENTRO_SOLICITANTE'),
    $solicitante . '<br>' . $contato . " ({$conta})",
]];
[$doTipo, $daEntrega] = $this->respostas + [[], []];
// PEN-004: CPF, documentos, endereço e dados bancários saem cobertos na captura dos achados.
$pessoal = fn (array $linha): string => $linha[2] ? DadoPessoal::marcar($this->escape($linha[1]))
    : $this->escape($linha[1]);
$doTipo = array_map(
    fn (array $linha): array => [$linha[0], '<span class="centro-texto-longo">' . $pessoal($linha) . '</span>'],
    $doTipo
);
$daEntrega = array_map(fn (array $linha): array => [$linha[0], $pessoal($linha)], $daEntrega);
if ((string) $item->coordenacao !== '') {
    $rotulo = $this->nomes->bloco('o_pedido')->rotulo('coordenacao', 'COM_CENTRO_ADMINISTRATIVO_COORDENACAO');
    array_unshift($doTipo, [$rotulo, $this->escape((string) $item->coordenacao)]);
} elseif ($item->plataforma !== null) {
    $plataforma = $this->escape((string) $item->plataforma);
    array_unshift($doTipo, [Text::_('COM_CENTRO_ADMINISTRATIVO_PLATAFORMA'), $plataforma]);
}
$estados = [];
foreach (EstadoAdministrativo::cases() as $caso) {
    $estados[$caso->value] = $estado($caso->value);
}
// RN-168: cada correção enviada entra na linha do tempo, com o comentário.
$correcoes = array_map(static fn (object $correcao): array => [
    (string) $correcao->criado_em,
    htmlspecialchars(Text::sprintf('COM_CENTRO_TEMPO_CORRECAO', (int) $correcao->rodada), ENT_QUOTES, 'UTF-8')
        . ((string) $correcao->comentario === '' ? '' : '<br><q>'
        . htmlspecialchars((string) $correcao->comentario, ENT_QUOTES, 'UTF-8') . '</q>'),
], $this->correcoes);

echo Ficha::desenhar(
    [
        [Text::_('COM_CENTRO_GRUPO_QUEM_PEDE'), $quemPede],
        [Text::_('COM_CENTRO_ADM_TIPO_' . strtoupper((string) $item->tipo)), $doTipo],
        [Text::_('COM_CENTRO_ADM_ENTREGA_E_CONTABIL'), $daEntrega],
        [Text::_('COM_CENTRO_GRUPO_ANEXOS'), $anexos === [] ? [] : [[Text::_('COM_CENTRO_ADMINISTRATIVO_ANEXOS'),
            implode('<br>', $anexos)]]],
    ],
    Ficha::mudarEstado('administrativo.mudar', $estados, $item, [
        'campo' => 'texto',
        'valor' => (string) $item->texto_financeiro,
        'rotulo' => 'COM_CENTRO_ADMINISTRATIVO_TEXTO',
        'dica' => 'COM_CENTRO_ADMINISTRATIVO_TEXTO_DICA',
        'limite' => 2000,
    ]),
    Ficha::tempo($item, $estado((string) $item->estado), $correcoes)
);
