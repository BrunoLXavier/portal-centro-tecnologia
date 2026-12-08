<?php

/**
 * Tela 7: enviar notícia, com ou sem login (RN-30, RN-31, RN-35, RN-37, RN-38), no padrão do pedido de visita:
 * o bloco "Solicitante" primeiro (RN-55) e depois "A notícia" (mockup da fase 2 dos formulários). Categoria
 * opcional, sem edição nem seção da Conecta News, e um campo só de fotos, cada uma com a sua autorização
 * (achados 84 a 86).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\NoticiaEnviada;
use Firjan\Component\Centro\Site\Helper\BlocoSolicitante;
use Firjan\Component\Centro\Site\Helper\Escolha;
use Firjan\Component\Centro\Site\Helper\FormularioDoSite;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Noticia\HtmlView $this */

$recursos = $this->getDocument()->getWebAssetManager()->useScript('form.validate');
FormularioDoSite::usar($this->getDocument());
$valor = fn (string $nome): string => $this->escape((string) ($this->dados[$nome] ?? ''));
$erro = fn (string $nome): string => isset($this->erros[$nome])
    ? '<div class="invalid-feedback d-block" id="erro-' . $nome . '">' . $this->escape($this->erros[$nome]) . '</div>'
    : '';
$classe = fn (string $nome, string $base): string => $base . (isset($this->erros[$nome]) ? ' is-invalid' : '');
$desenho = $this->desenho;
// Rótulo como o do formulário do Joomla no pedido de visita, colado ao campo.
$rotulo = fn (string $nome, string $chave, bool $obrigatorio = false): string => '<label for="jform_' . $nome . '">'
    . $desenho->rotulo($nome, $chave) . ($desenho->obrigatorio($nome, $obrigatorio) ? ' *' : '') . '</label>';
$texto = fn (string $nome, string $chave, string $extra = ''): string => '<div class="control-group">'
    . $rotulo($nome, $chave, true) . '<input class="' . $classe($nome, 'form-control') . '" type="text" id="jform_'
    . $nome . '" name="jform[' . $nome . ']" value="' . $valor($nome) . '" '
    . $desenho->atributos($nome, 'required ' . $extra) . '>' . $erro($nome) . '</div>';
// Lista em linhas ou em seleção, conforme o tamanho (RN-06, chamado 60).
$lista = fn (string $nome, string $rotulo, array $opcoes, string $vazio = ''): string => Escolha::campo(
    $nome,
    $desenho->texto($nome, $rotulo),
    $opcoes,
    (string) ($this->dados[$nome] ?? ''),
    $desenho->vazio($nome, $vazio === '' ? '' : Text::_($vazio)),
    $erro($nome)
);
$campos = ['nome', 'unidade_id', 'unidade_nome', 'cargo_id', 'cargo_id_outro', 'email', 'telefone'];
$solicitante = new BlocoSolicitante(
    array_map(fn (string $nome): string => (string) ($this->dados[$nome] ?? ''), array_combine($campos, $campos)),
    $this->erros
);
// RN-185: a ajuda vem do catálogo, entre o rótulo e o campo (o título do botão, antes, escondia a de Texto).
$ajudaDe = static fn (string $nome): string => ($ajuda = $desenho->ajuda($nome, '')) === ''
    ? '' : '<div class="form-text">' . $ajuda . '</div>';
$opcional = fn (string $nome, string $chave, string $extra): string => '<div class="control-group">'
    . $rotulo($nome, $chave) . $ajudaDe($nome)
    . '<input class="' . $classe($nome, 'form-control') . '" type="text" id="jform_'
    . $nome . '" name="jform[' . $nome . ']" value="' . $valor($nome) . '" ' . $desenho->atributos($nome, $extra) . '>'
    . $erro($nome) . '</div>';
// O título do botão vai antes do primeiro dos dois campos dele.
$botao = function (): string {
    static $feito = false;
    $html = $feito ? '' : '<h3 class="h6 mt-3">' . Text::_('COM_CENTRO_NOTICIA_BOTAO') . '</h3>'
        . '<p class="form-text mt-0">' . Text::_('COM_CENTRO_NOTICIA_BOTAO_DICA') . '</p>';
    $feito = true;

    return $html;
};
?>
<div class="centro-pedido centro-noticia">
    <h1><?php echo $this->desenho->textos()->linha('titulo', Text::_('COM_CENTRO_NOTICIA_TITULO')); ?></h1>
    <?php // RN-97 (achado 91): a faixa dos outros formulários, com o prazo da Conecta News numa segunda faixa. ?>
    <p class="centro-pedido__prazo"><?php echo $this->desenho->textos()->corpo(
        'introducao',
        Text::_('COM_CENTRO_NOTICIA_INTRO'),
        'centro-pedido__prazo'
    ); ?></p>
    <p class="centro-pedido__prazo"><strong><?php echo $this->escape($this->prazo); ?></strong></p>
    <form action="<?php echo Route::_('index.php?option=com_centro&task=noticia.enviar'); ?>" method="post"
        id="centro-noticia" class="form-validate" enctype="multipart/form-data" novalidate
        data-resumo>
        <?php echo $desenho->blocos([
            'solicitante' => fn (): string => $solicitante->html(
                $this->unidades,
                $this->cargos,
                $recursos,
                $desenho->comum('solicitante')
            ),
            'a_noticia' => fn (): string => $desenho->cabecalhoDoBloco(
                'a_noticia',
                Text::_('COM_CENTRO_NOTICIA_A_NOTICIA')
            )
                . $desenho->campos('a_noticia', [
                    'sobre' => fn (): string => $this->loadTemplate('sobre'),
                    'titulo' => fn (): string
                        => $texto('titulo', 'COM_CENTRO_NOTICIA_CAMPO_TITULO', 'maxlength="200"'),
                    'texto' => fn (): string => '<div class="control-group">'
                        . $rotulo('texto', 'COM_CENTRO_NOTICIA_CAMPO_TEXTO', true)
                        . '<textarea class="' . $classe('texto', 'form-control') . '" id="jform_texto" '
                        . 'name="jform[texto]" '
                        . $desenho->atributos('texto', 'rows="8" required aria-describedby="texto-dica"') . '>'
                        . $valor('texto') . '</textarea><div class="form-text" id="texto-dica">'
                        . $desenho->ajuda('texto', 'COM_CENTRO_NOTICIA_TEXTO_DICA') . '</div>'
                        . $erro('texto') . '</div>',
                    'categoria_id' => fn (): string => $lista(
                        'categoria_id',
                        'COM_CENTRO_NOTICIA_CATEGORIA',
                        $this->categorias,
                        'COM_CENTRO_NOTICIA_SEM_CATEGORIA'
                    ),
                    'fotos' => fn (): string => $this->loadTemplate('fotos'),
                    'botao_texto' => fn (): string => $botao()
                        . $opcional('botao_texto', 'COM_CENTRO_NOTICIA_BOTAO_TEXTO', 'maxlength="60"'),
                    'botao_endereco' => fn (): string => $botao()
                        . $opcional(
                            'botao_endereco',
                            'COM_CENTRO_NOTICIA_BOTAO_ENDERECO',
                            'maxlength="255" inputmode="url"'
                        ),
                ]),
        ]); ?>

        <?php // Armadilha para robôs (RN-23, RN-38): fora da tela, fora do Tab e fora do leitor de tela. ?>
        <div aria-hidden="true" style="position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden">
            <label for="jform_site_web"><?php echo Text::_('COM_CENTRO_PEDIDO_ARMADILHA'); ?></label>
            <input type="text" name="jform[<?php echo NoticiaEnviada::ARMADILHA; ?>]" id="jform_site_web" value=""
                tabindex="-1" autocomplete="off">
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-fill validate">
                <?php echo Text::_('COM_CENTRO_ENVIAR_PAUTA'); ?></button>
            <a class="btn btn-outline-primary" href="<?php echo Uri::root(); ?>">
                <?php echo Text::_('COM_CENTRO_PEDIDO_CANCELAR'); ?></a>
        </div>
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
    <?php if ($this->emailSetor !== '') : ?>
        <p class="small mt-3">
            <?php echo $this->escape(Text::sprintf('COM_CENTRO_PEDIDO_PREFERE_EMAIL', $this->emailSetor)); ?></p>
    <?php endif; ?>
</div>
