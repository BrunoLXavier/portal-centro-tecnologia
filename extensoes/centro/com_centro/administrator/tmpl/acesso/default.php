<?php

/**
 * RF-55, RF-56 e RN-91 (telas 10 e 11 do mockup da fase 3): o Solicitante primeiro (RN-55), quem recebe, os acessos
 * e a biossegurança, só para leitura. O grupo Segurança vê o CPF inteiro, os arquivos e a mudança de estado; a
 * Administração vê o CPF mascarado e só acompanha. RN-168: em duas colunas, com a linha do tempo.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Acesso\EstadoAcesso;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Helper\DadoPessoal;
use Firjan\Component\Centro\Administrator\Helper\Ficha;
use Firjan\Component\Centro\Administrator\Helper\NomesDaFicha;
use Firjan\Component\Centro\Administrator\Helper\OutrosDaFicha;
use Firjan\Component\Centro\Administrator\Helper\Subtitulo;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Acesso\HtmlView $this */

$item = $this->item;
$estado = static fn (string $valor): string => Text::_('COM_CENTRO_ACESSO_ESTADO_' . strtoupper($valor));
// RF-78: o texto do "Outro" de cada lista vai junto do campo.
$outros = OutrosDaFicha::de('acesso', (int) $item->id);
$solicitante = DadoPessoal::comResto($this->escape((string) $item->nome), $outros->junto('cargo_id', $this->escape(
    implode(', ', array_filter([(string) $item->unidade, (string) $item->cargo]))
)));
$contato = DadoPessoal::marcar($this->escape(implode(' · ', array_filter([(string) $item->email,
    (string) $item->telefone]))));
$conta = Text::_((int) $item->conta_id > 0 ? 'COM_CENTRO_NOTICIA_COM_CONTA' : 'COM_CENTRO_NOTICIA_SEM_CONTA');
$juntar = fn (string $lista): string => $this->escape(implode(', ', $this->escolhas[$lista] ?? []));
$arquivos = array_map(
    fn ($arquivo): string => '<a href="' . Route::_('index.php?option=com_centro&task=acesso.arquivo&id='
        . $arquivo->id . '&' . Session::getFormToken() . '=1') . '">' . $this->escape($arquivo->nomeOriginal) . '</a>',
    $this->arquivos
);
$quantos = $this->quantosArquivos;
// RN-119: o nome atual de cada campo; o desligado que o pedido preencheu vem com a marca.
$nomes = NomesDaFicha::de('acesso');
$quemPede = $nomes->linhas([
    'solicitante' => [
        'COM_CENTRO_SOLICITANTE',
        $solicitante . '<br>' . $contato . " ({$conta})",
    ],
    'recebe_nome' => ['COM_CENTRO_ACESSO_QUEM_RECEBE', DadoPessoal::marcar($this->escape(
        (string) $item->recebe_nome . ' · ' . (string) $item->recebe_telefone
    ))],
]);
$pedido = [
    'cpf' => ['COM_CENTRO_ACESSO_CPF', DadoPessoal::marcar($this->escape($this->cpf))],
    'cracha' => ['COM_CENTRO_ACESSO_CRACHA', $this->escape((string) $item->cracha)],
    'contratacao_id' => ['COM_CENTRO_ACESSO_CONTRATACAO', $outros->junto(
        'contratacao_id',
        $this->escape((string) $item->contratacao)
    )],
    'hub' => ['COM_CENTRO_ACESSO_HUB', $outros->junto('hub', $juntar(Lista::AcessosHub->value))],
    'comuns' => ['COM_CENTRO_ACESSO_COMUNS', $outros->junto('comuns', $juntar(Lista::AcessosComuns->value))],
    'area_restrita_id' => [
        'COM_CENTRO_ACESSO_AREA',
        $outros->junto('area_restrita_id', $this->escape((string) $item->area)),
    ],
    'treinamento' => ['COM_CENTRO_ACESSO_TREINAMENTO', $item->treinamento_em === null ? ''
        : HTMLHelper::_('date', $item->treinamento_em, 'd/m/Y', null)],
];
$anexos = $nomes->linhas([
    'de_acordo' => ['COM_CENTRO_ACESSO_DE_ACORDO', $this->podeDecifrar ? implode(' · ', $arquivos)
        : ($quantos === 0 ? '' : Text::_('COM_CENTRO_ACESSO_ARQUIVOS_SO_SEGURANCA'))],
]);
$estados = [];
foreach (EstadoAcesso::cases() as $caso) {
    $estados[$caso->value] = $estado($caso->value);
}
// Quem não muda o estado (a Administração) só o lê, entre os dados do pedido.
if (!$this->podeMudar) {
    $pedido['estado'] = ['COM_CENTRO_MANUTENCAO_ESTADO', $estado((string) $item->estado)
        . ($item->motivo === null ? '' : ': ' . $this->escape((string) $item->motivo))];
}
$decisao = $this->podeMudar ? Ficha::mudarEstado(
    'acesso.mudar',
    $estados,
    $item
) : '';

echo Subtitulo::dePessoa((string) $item->nome, (string) $item->contratacao);
echo Ficha::desenhar(
    [
        [Text::_('COM_CENTRO_GRUPO_QUEM_PEDE'), $quemPede],
        [Text::_('COM_CENTRO_GRUPO_PEDIDO'), $nomes->linhas($pedido)],
        [Text::_('COM_CENTRO_GRUPO_ANEXOS'), $anexos],
    ],
    $decisao,
    Ficha::tempo($item, $estado((string) $item->estado))
);
