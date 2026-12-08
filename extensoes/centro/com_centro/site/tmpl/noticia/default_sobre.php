<?php

/**
 * "Sobre o quê?" no Enviar notícia (tela 9 do mockup dos formulários, RN-53): um pedido realizado da própria conta,
 * uma atividade fora do prédio, com os campos dela, ou outro assunto. Os blocos abrem pela escolha (script abaixo).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\AtividadeExterna;
use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\NoticiaEnviada;
use Firjan\Component\Centro\Administrator\Dominio\Listas\RespostaOutro;
use Firjan\Component\Centro\Site\Helper\AjudaNoCampo;
use Firjan\Component\Centro\Site\Helper\Escolha;
use Firjan\Component\Centro\Site\Helper\OpcaoOutro;
use Firjan\Component\Centro\Site\Helper\TextoDoOutro;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Noticia\HtmlView $this */

$valor = fn (string $nome): string => (string) ($this->dados[$nome] ?? '');
$erro = fn (string $nome): string => isset($this->erros[$nome])
    ? '<div class="invalid-feedback d-block" id="erro-' . $nome . '">' . $this->escape($this->erros[$nome]) . '</div>'
    : '';
$desenho = $this->desenho;
$lista = fn (string $nome, string $rotulo, array $opcoes): string => Escolha::campo(
    $nome,
    $desenho->texto($nome, $rotulo),
    $opcoes,
    $valor($nome),
    $desenho->vazio($nome, ''),
    $erro($nome)
);
$campo = fn (string $nome, string $rotulo, string $tipo, string $extra, bool $obrigatorio = true): string
    => '<div class="control-group"><label for="jform_' . $nome . '">' . $desenho->rotulo($nome, $rotulo)
    . ($desenho->obrigatorio($nome, $obrigatorio) ? ' *' : '') . '</label><input class="form-control" type="' . $tipo
    . '" id="jform_' . $nome . '" name="jform[' . $nome . ']" value="' . $this->escape($valor($nome)) . '" '
    . $desenho->atributos($nome, $extra) . '>' . $erro($nome) . '</div>';
$sobre = array_filter([
    NoticiaEnviada::SOBRE_PEDIDO => $this->entrou
        ? ['COM_CENTRO_NOTICIA_SOBRE_PEDIDO', 'COM_CENTRO_NOTICIA_SOBRE_PEDIDO_DICA'] : null,
    NoticiaEnviada::SOBRE_ATIVIDADE
        => ['COM_CENTRO_NOTICIA_SOBRE_ATIVIDADE', 'COM_CENTRO_NOTICIA_SOBRE_ATIVIDADE_DICA'],
    NoticiaEnviada::SOBRE_OUTRO => ['COM_CENTRO_NOTICIA_SOBRE_OUTRO', null],
]);
$opcoesDoSobre = [];
foreach ($sobre as $chave => [$texto, $dica]) {
    $definicao = $dica === null ? null : Text::_($dica);
    $opcoesDoSobre[] = ['valor' => $chave, 'texto' => Text::_($texto), 'definicao' => $definicao];
}
// O nome que a administração deu fica: o script só troca o nome de hoje.
$nomes = $desenho->renomeado('atividade_nome') ? [] : [
    'visita' => Text::_('COM_CENTRO_NOTICIA_ATIVIDADE_INSTITUICAO'),
    'evento' => Text::_('COM_CENTRO_NOTICIA_ATIVIDADE_EVENTO_NOME'),
];
// RN-179: as duas listas terminam com "Outro", que abre o texto dele.
$comOutro = fn (string $nome, string $rotulo, array $opcoes): string => AjudaNoCampo::por(
    $lista($nome, $rotulo, [...$opcoes, OpcaoOutro::linha()]),
    OpcaoOutro::texto('jform[' . $nome . ']', AtividadeExterna::OUTROS[$nome], new TextoDoOutro(
        $valor($nome . '_outro'),
        $erro($nome . '_outro'),
        $valor($nome) === RespostaOutro::VALOR
    ))
);
// Formato e participação abrem juntos, só no evento: vão no lugar do primeiro dos dois que aparece.
$doEvento = fn (): string => '<div data-sobre-evento>' . $desenho->campos('a_noticia', [
    'atividade_formato_id' => fn (): string
        => $comOutro('atividade_formato_id', 'COM_CENTRO_NOTICIA_ATIVIDADE_FORMATO', $this->formatos),
    'atividade_participacao_id' => fn (): string
        => $comOutro('atividade_participacao_id', 'COM_CENTRO_NOTICIA_ATIVIDADE_PARTICIPACAO', $this->participacoes),
]) . '</div>';
$empresas = fn (): string => '<div class="control-group"><label for="jform_atividade_empresas">'
    . $desenho->rotulo('atividade_empresas', 'COM_CENTRO_NOTICIA_ATIVIDADE_EMPRESAS')
    . ($desenho->obrigatorio('atividade_empresas', false) ? ' *' : '') . '</label>'
    . '<textarea class="form-control" id="jform_atividade_empresas" name="jform[atividade_empresas]" '
    . $desenho->atributos('atividade_empresas', 'rows="2"') . '>' . $this->escape($valor('atividade_empresas'))
    . '</textarea></div>';
$tipos = [
    ['valor' => AtividadeExterna::VISITA, 'texto' => Text::_('COM_CENTRO_NOTICIA_ATIVIDADE_VISITA')],
    ['valor' => AtividadeExterna::EVENTO, 'texto' => Text::_('COM_CENTRO_NOTICIA_ATIVIDADE_EVENTO')],
];
?>
<?php // RN-185: os blocos de cada assunto trazem ajudas próprias; a do "Sobre o quê?" entra na escolha. ?>
<?php echo AjudaNoCampo::por(
    $lista('sobre', 'COM_CENTRO_NOTICIA_SOBRE', $opcoesDoSobre),
    '<div class="form-text">' . $desenho->ajuda('sobre', '') . '</div>'
); ?>
<?php if ($this->entrou) : ?>
    <div class="centro-pedido__revela" data-sobre="<?php echo NoticiaEnviada::SOBRE_PEDIDO; ?>">
        <?php echo $this->pedidos === []
            ? '<p class="small">' . Text::_('COM_CENTRO_NOTICIA_SEM_PEDIDOS') . '</p>' . $erro('visita_id')
            : $desenho->campos('a_noticia', [
                'visita_id' => fn (): string => $lista('visita_id', 'COM_CENTRO_NOTICIA_QUAL_PEDIDO', $this->pedidos),
            ]); ?>
    </div>
<?php endif; ?>
<div class="centro-pedido__revela" data-sobre="<?php echo NoticiaEnviada::SOBRE_ATIVIDADE; ?>"
    data-nomes="<?php echo $this->escape((string) json_encode($nomes)); ?>">
    <?php echo $desenho->campos('a_noticia', [
        'atividade_tipo' => fn (): string => $lista('atividade_tipo', 'COM_CENTRO_NOTICIA_ATIVIDADE_TIPO', $tipos),
        'atividade_data' => fn (): string
            => $campo('atividade_data', 'COM_CENTRO_NOTICIA_ATIVIDADE_DATA', 'date', ''),
        'atividade_nome' => fn (): string
            => $campo('atividade_nome', 'COM_CENTRO_NOTICIA_ATIVIDADE_NOME', 'text', 'maxlength="255"'),
        'atividade_formato_id' => $doEvento,
        'atividade_participacao_id' => fn (): string => $desenho->aparece('atividade_formato_id') ? '' : $doEvento(),
        'atividade_contatos' => fn (): string
            => $campo('atividade_contatos', 'COM_CENTRO_NOTICIA_ATIVIDADE_CONTATOS', 'number', 'min="0"'),
        'atividade_empresas' => $empresas,
    ]); ?>
</div>
<?php
// O nome muda com o tipo: instituição visitada ou nome do evento; formato e participação só no evento.
$this->getDocument()->getWebAssetManager()->addInlineScript(<<<'JS'
document.addEventListener('DOMContentLoaded', () => {
    const marcado = (nome) => document.querySelector(`[name="jform[${nome}]"]:checked, select[name="jform[${nome}]"]`);
    const rotulo = document.querySelector('label[for="jform_atividade_nome"]');
    const textos = JSON.parse(rotulo?.closest('[data-sobre]')?.dataset.nomes || '{}');
    const mostrar = () => {
        const sobre = marcado('sobre')?.value ?? '';
        document.querySelectorAll('[data-sobre]').forEach((bloco) => {
            const aberto = bloco.dataset.sobre === sobre;
            bloco.hidden = !aberto;
            bloco.querySelectorAll('input, select, textarea').forEach((campo) => { campo.disabled = !aberto; });
        });
        const evento = marcado('atividade_tipo')?.value === 'evento';
        const blocoDoEvento = document.querySelector('[data-sobre-evento]');
        if (blocoDoEvento && sobre === 'atividade') {
            blocoDoEvento.hidden = !evento;
            blocoDoEvento.querySelectorAll('input, select').forEach((campo) => { campo.disabled = !evento; });
        }
        if (rotulo && textos.visita) {
            rotulo.textContent = (evento ? textos.evento : textos.visita) + ' *';
        }
    };
    document.querySelectorAll('[name="jform[sobre]"], [name="jform[atividade_tipo]"]')
        .forEach((campo) => campo.addEventListener('change', mostrar));
    mostrar();
});
JS);
