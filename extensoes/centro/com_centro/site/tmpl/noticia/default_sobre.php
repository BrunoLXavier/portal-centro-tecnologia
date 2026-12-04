<?php

/**
 * "Sobre o quê?" no Enviar notícia (tela 9 do mockup dos formulários, RN-53): um pedido realizado da própria conta,
 * uma atividade fora do prédio, com os campos dela, ou outro assunto. Os blocos abrem pela escolha (script abaixo).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\AtividadeExterna;
use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\NoticiaEnviada;
use Firjan\Component\Centro\Site\Helper\Escolha;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Noticia\HtmlView $this */

$valor = fn (string $nome): string => (string) ($this->dados[$nome] ?? '');
$erro = fn (string $nome): string => isset($this->erros[$nome])
    ? '<div class="invalid-feedback d-block" id="erro-' . $nome . '">' . $this->escape($this->erros[$nome]) . '</div>'
    : '';
$lista = fn (string $nome, string $rotulo, array $opcoes): string
    => Escolha::campo($nome, Text::_($rotulo), $opcoes, $valor($nome), '', $erro($nome));
$campo = fn (string $nome, string $rotulo, string $tipo, string $extra, bool $obrigatorio = true): string
    => '<div class="control-group"><label for="jform_' . $nome . '">' . Text::_($rotulo) . ($obrigatorio ? ' *' : '')
    . '</label><input class="form-control" type="' . $tipo . '" id="jform_' . $nome . '" name="jform[' . $nome
    . ']" value="' . $this->escape($valor($nome)) . '" ' . $extra . '>' . $erro($nome) . '</div>';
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
$nomes = [
    'visita' => Text::_('COM_CENTRO_NOTICIA_ATIVIDADE_INSTITUICAO'),
    'evento' => Text::_('COM_CENTRO_NOTICIA_ATIVIDADE_EVENTO_NOME'),
];
$tipos = [
    ['valor' => AtividadeExterna::VISITA, 'texto' => Text::_('COM_CENTRO_NOTICIA_ATIVIDADE_VISITA')],
    ['valor' => AtividadeExterna::EVENTO, 'texto' => Text::_('COM_CENTRO_NOTICIA_ATIVIDADE_EVENTO')],
];
?>
<?php echo $lista('sobre', 'COM_CENTRO_NOTICIA_SOBRE', $opcoesDoSobre); ?>
<?php if ($this->entrou) : ?>
    <div class="centro-pedido__revela" data-sobre="<?php echo NoticiaEnviada::SOBRE_PEDIDO; ?>">
        <?php echo $this->pedidos === []
            ? '<p class="small">' . Text::_('COM_CENTRO_NOTICIA_SEM_PEDIDOS') . '</p>' . $erro('visita_id')
            : $lista('visita_id', 'COM_CENTRO_NOTICIA_QUAL_PEDIDO', $this->pedidos); ?>
    </div>
<?php endif; ?>
<div class="centro-pedido__revela" data-sobre="<?php echo NoticiaEnviada::SOBRE_ATIVIDADE; ?>"
    data-nomes="<?php echo $this->escape((string) json_encode($nomes)); ?>">
    <?php echo $lista('atividade_tipo', 'COM_CENTRO_NOTICIA_ATIVIDADE_TIPO', $tipos)
        . $campo('atividade_data', 'COM_CENTRO_NOTICIA_ATIVIDADE_DATA', 'date', '')
        . $campo('atividade_nome', 'COM_CENTRO_NOTICIA_ATIVIDADE_NOME', 'text', 'maxlength="255"'); ?>
    <div data-sobre-evento>
        <?php echo $lista('atividade_formato_id', 'COM_CENTRO_NOTICIA_ATIVIDADE_FORMATO', $this->formatos)
            . $lista('atividade_participacao_id', 'COM_CENTRO_NOTICIA_ATIVIDADE_PARTICIPACAO', $this->participacoes); ?>
    </div>
    <?php echo $campo('atividade_contatos', 'COM_CENTRO_NOTICIA_ATIVIDADE_CONTATOS', 'number', 'min="0"'); ?>
    <div class="control-group">
        <label for="jform_atividade_empresas"><?php echo Text::_('COM_CENTRO_NOTICIA_ATIVIDADE_EMPRESAS'); ?></label>
        <textarea class="form-control" id="jform_atividade_empresas" name="jform[atividade_empresas]" rows="2"><?php
            echo $this->escape($valor('atividade_empresas')); ?></textarea>
    </div>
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
