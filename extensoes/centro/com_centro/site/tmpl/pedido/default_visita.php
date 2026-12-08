<?php

/**
 * Bloco "A visita" (tela 4, RN-26): um trecho por campo, desenhados na ordem da configuração (RN-114); o dependente
 * ("Qual é o objetivo?", "Qual projeto?") vai no trecho do campo de cima, que o abre (RN-117).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PedidoDeVisita;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Site\Helper\AjudaNoCampo;
use Firjan\Component\Centro\Site\Helper\Escolha;
use Firjan\Component\Centro\Site\Helper\OpcaoOutro;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Pedido\HtmlView $this */

$tela = $this->tela;
$desenho = $this->desenho;
/**
 * Lista em linhas ou em seleção, conforme o tamanho (RN-06): Tipo, Objetivo e Área de interesse (chamados 20 e 64).
 * Todas terminam com "Outro" (RN-179): no Objetivo, ele abre o "Qual é o objetivo?" de sempre (RN-04); nas demais,
 * o texto do "Outro".
 *
 * @param list<Opcao> $opcoes
 */
$escolha = function (string $nome, string $rotulo, array $opcoes) use ($tela, $desenho): string {
    $linhas = array_map(static fn (Opcao $opcao): array
        => ['valor' => (string) $opcao->id, 'texto' => $opcao->nome, 'definicao' => $opcao->complemento], $opcoes);
    $outro = OpcaoOutro::linha();
    $lista = PedidoDeVisita::OUTROS[$nome] ?? null;
    if ($lista === null) {
        $outro['valor'] = (string) PedidoDeVisita::NAO_ESTA_NA_LISTA;
    }
    $linhas[] = $outro;
    $texto = $desenho->texto($nome, $rotulo);
    $html = Escolha::campo($nome, $texto, $linhas, $tela->valor($nome), $desenho->vazio($nome, ''), $tela->erro($nome));

    return $lista === null ? $html : AjudaNoCampo::por($html, $tela->outro($nome, $lista));
};
// Iniciativa: escolha fixa, por serem binárias (RN-29).
$fixa = static function (string $nome, string $rotulo, array $valores) use ($tela, $desenho): string {
    $linhas = [];
    foreach ($valores as $valor => $texto) {
        $linhas[] = ['valor' => (string) $valor, 'texto' => Text::_($texto)];
    }
    $texto = $desenho->texto($nome, $rotulo);

    return Escolha::campo($nome, $texto, $linhas, $tela->valor($nome), $desenho->vazio($nome, ''), $tela->erro($nome));
};
?>
        <h2><?php echo $desenho->tituloDoBloco('a_visita', Text::_('COM_CENTRO_PEDIDO_A_VISITA')); ?></h2>
        <?php echo $desenho->introducaoDoBloco('a_visita') . $desenho->campos('a_visita', [
            'tipo_id' => fn (): string => $escolha('tipo_id', 'COM_CENTRO_PEDIDO_TIPO', $this->tipos),
            'area_interesse_id' => fn (): string
                => $escolha('area_interesse_id', 'COM_CENTRO_PEDIDO_AREA_INTERESSE', $this->areas),
            'objetivo_id' => fn (): string
                => $escolha('objetivo_id', 'COM_CENTRO_PEDIDO_OBJETIVO', $this->objetivos),
            'objetivo_texto' => fn (): string => $tela->campo('objetivo_texto'),
            'de_projeto' => fn (): string => $tela->simNao('de_projeto', 'COM_CENTRO_PEDIDO_DE_PROJETO', false),
            'projeto' => fn (): string => '<div class="centro-pedido__revela" data-revela="de_projeto">'
                . $tela->campo('projeto') . '</div>',
            'iniciativa' => fn (): string => $fixa('iniciativa', 'COM_CENTRO_PEDIDO_INICIATIVA', [
                'interna' => 'COM_CENTRO_PEDIDO_INTERNA',
                'cliente' => 'COM_CENTRO_PEDIDO_CLIENTE',
            ]),
        ]); ?>
