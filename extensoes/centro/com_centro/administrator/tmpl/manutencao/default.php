<?php

/**
 * RF-14 e RN-60 (tela 9 do mockup da fase 2): o Solicitante primeiro (RN-55), os dados do pedido só para leitura e
 * a mudança de estado; "Não atendido" exige o motivo, que quem pediu lê. RN-168: em duas colunas, com a linha do tempo.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Manutencao\EstadoManutencao;
use Firjan\Component\Centro\Administrator\Helper\DadoPessoal;
use Firjan\Component\Centro\Administrator\Helper\Ficha;
use Firjan\Component\Centro\Administrator\Helper\OutrosDaFicha;
use Firjan\Component\Centro\Administrator\Helper\NomesDaFicha;
use Firjan\Component\Centro\Administrator\Helper\Subtitulo;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Manutencao\HtmlView $this */

$item = $this->item;
$texto = static fn (string $prefixo, string $valor): string => Text::_($prefixo . strtoupper($valor));
// RF-78: o texto do "Outro" do cargo vai junto do Solicitante.
$solicitante = DadoPessoal::comResto(
    $this->escape((string) $item->nome),
    OutrosDaFicha::de('manutencao', (int) $item->id)->junto('cargo_id', $this->escape(
        implode(', ', array_filter([(string) $item->unidade, (string) $item->cargo]))
    ))
);
$contato = DadoPessoal::marcar($this->escape(implode(' · ', array_filter([(string) $item->email,
    (string) $item->telefone]))));
$conta = Text::_((int) $item->conta_id > 0 ? 'COM_CENTRO_NOTICIA_COM_CONTA' : 'COM_CENTRO_NOTICIA_SEM_CONTA');
// RN-119: o nome atual de cada campo; o desligado que o pedido preencheu vem com a marca.
$nomes = NomesDaFicha::de('manutencao');
$quemPede = $nomes->linhas([
    'solicitante' => [
        'COM_CENTRO_SOLICITANTE',
        $solicitante . '<br>' . $contato . " ({$conta})",
    ],
]);
$pedido = $nomes->linhas([
    'tipo' => ['COM_CENTRO_MANUTENCAO_TIPO', $texto('COM_CENTRO_MANUTENCAO_TIPO_', (string) $item->tipo)],
    'prioridade' => [
        'COM_CENTRO_MANUTENCAO_PRIORIDADE',
        $texto('COM_CENTRO_MANUTENCAO_PRIORIDADE_', (string) $item->prioridade),
    ],
    'justificativa' => [
        'COM_CENTRO_MANUTENCAO_JUSTIFICATIVA',
        nl2br($this->escape((string) $item->justificativa)),
    ],
    'descricao' => ['COM_CENTRO_MANUTENCAO_DESCRICAO', nl2br($this->escape((string) $item->descricao))],
    'equipamento' => ['COM_CENTRO_MANUTENCAO_EQUIPAMENTO', $this->escape((string) $item->equipamento)],
]);
$estados = [];
foreach (EstadoManutencao::cases() as $estado) {
    $estados[$estado->value] = $texto('COM_CENTRO_MANUTENCAO_ESTADO_', $estado->value);
}
$decisao = Ficha::mudarEstado(
    'manutencao.mudar',
    $estados,
    $item
);

echo Subtitulo::de(mb_strimwidth((string) $item->descricao, 0, 90, '…'));
echo Ficha::desenhar(
    [[Text::_('COM_CENTRO_GRUPO_QUEM_PEDE'), $quemPede], [Text::_('COM_CENTRO_GRUPO_PEDIDO'), $pedido]],
    $decisao,
    Ficha::tempo($item, $estados[(string) $item->estado] ?? (string) $item->estado)
);
