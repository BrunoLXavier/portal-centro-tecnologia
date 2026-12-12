<?php

/**
 * "Pedir acesso" (telas 1, 2 e 7 do mockup da fase 3): o bloco Solicitante (RN-55), "Quem vai receber o acesso"
 * (RN-86) e, em default_acessos.php e default_biosseguranca.php, "Acessos" e "Biossegurança" (RN-87 a RN-89), na
 * ordem da configuração (RN-114). Sem a chave da cifra, só o aviso.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Helper\DadoPessoal;
use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\PedidoDeAcesso;
use Firjan\Component\Centro\Site\Helper\BlocoSolicitante;
use Firjan\Component\Centro\Site\Helper\FormularioDoSite;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Acesso\HtmlView $this */

if (!$this->disponivel) : ?>
<div class="centro-pedido centro-acesso">
    <h1><?php echo Text::_('COM_CENTRO_SITE_ACESSO_TITULO'); ?></h1>
    <p class="centro-pedido__prazo"><?php echo Text::_('COM_CENTRO_SITE_ACESSO_FORA_DO_AR'); ?></p>
</div>
    <?php return;
endif;

$recursos = $this->getDocument()->getWebAssetManager()->useScript('form.validate');
FormularioDoSite::usar($this->getDocument());
$texto = fn (string $nome): string => is_string($this->dados[$nome] ?? null) ? $this->dados[$nome] : '';
$valor = fn (string $nome): string => $this->escape($texto($nome));
$erro = fn (string $nome): string => isset($this->erros[$nome])
    ? '<div class="invalid-feedback d-block" id="erro-' . $nome . '">' . $this->escape($this->erros[$nome]) . '</div>'
    : '';
$classe = fn (string $nome): string => 'form-control' . (isset($this->erros[$nome]) ? ' is-invalid' : '');
$desenho = $this->desenho;
$campo = function (
    string $nome,
    string $chave,
    string $extra,
    string $dica = ''
) use (
    $desenho,
    $classe,
    $valor,
    $erro
): string {
    $extra = $desenho->atributos($nome, $extra);

    return '<div class="control-group"><label for="jform_' . $nome . '">' . $desenho->rotulo($nome, $chave)
        . (str_contains($extra, 'required') ? ' *' : '') . '</label><input class="' . $classe($nome) . '" id="jform_'
        . $nome . '" name="jform[' . $nome . ']" value="' . $valor($nome) . '" ' . $extra
        . ($dica === '' ? '' : ' aria-describedby="' . $nome . '-dica"') . '>'
        . ($dica === '' ? ''
            : '<div class="form-text" id="' . $nome . '-dica">' . $desenho->ajuda($nome, $dica) . '</div>')
        . $erro($nome) . '</div>';
};
$solicitante = new BlocoSolicitante(
    array_filter($this->dados, 'is_string'),
    $this->erros,
    'nome',
    'COM_CENTRO_SITE_ACESSO_QUEM_VE'
);
$paraMim = $texto('para_mim') === '1';
$recursos->addInlineScript(<<<'JS'
// RN-86: "É para mim" esconde os campos de quem recebe; escondidos, eles não vão no envio.
document.addEventListener('DOMContentLoaded', () => {
    const marca = document.getElementById('jform_para_mim');
    const bloco = document.querySelector('[data-quem-recebe]');
    const mostrar = () => {
        bloco.hidden = marca.checked;
        bloco.querySelectorAll('input').forEach((campo) => { campo.disabled = bloco.hidden; });
    };
    marca.addEventListener('change', mostrar);
    mostrar();
});
JS);
?>
<div class="centro-pedido centro-acesso">
    <h1><?php echo $desenho->textos()->linha('titulo', Text::_('COM_CENTRO_SITE_ACESSO_TITULO')); ?></h1>
    <p class="centro-pedido__prazo"><?php echo $desenho->textos()->corpo(
        'introducao',
        Text::_('COM_CENTRO_SITE_ACESSO_PARA_QUE'),
        'centro-pedido__prazo'
    ); ?></p>
    <form action="<?php echo Route::_('index.php?option=com_centro&task=acesso.enviar'); ?>" method="post"
        id="centro-acesso" class="form-validate" enctype="multipart/form-data" novalidate data-indice data-resumo>
        <?php echo $desenho->blocos([
            'solicitante' => fn (): string => $solicitante->html(
                $this->unidades,
                $this->cargos,
                $recursos,
                $desenho->comum('solicitante')
            ),
            'quem_recebe' => fn (): string => $desenho->cabecalhoDoBloco(
                'quem_recebe',
                Text::_('COM_CENTRO_SITE_ACESSO_QUEM_RECEBE')
            )
                . $desenho->campos('quem_recebe', [
                    // RN-128: a caixa é um cartão, com a explicação dentro.
                    'para_mim' => fn (): string => '<div class="escolha"><label class="escolha__item"><input '
                        . 'type="checkbox" name="jform[para_mim]" id="jform_para_mim" value="1" '
                        . 'aria-describedby="para_mim-dica"' . ($paraMim ? ' checked' : '') . '>'
                        . '<span class="escolha__texto">'
                        . $desenho->rotulo('para_mim', 'COM_CENTRO_SITE_ACESSO_PARA_MIM')
                        . '<small class="escolha__definicao" id="para_mim-dica">'
                        . $desenho->ajuda('para_mim', 'COM_CENTRO_SITE_ACESSO_PARA_MIM_DICA') . ' '
                        . Text::_('COM_CENTRO_SITE_ACESSO_TELEFONE_OBRIGATORIO') . '</small></span></label></div>',
                    // Os dois abrem e fecham juntos (RN-86): vão no lugar do nome, na ordem entre eles.
                    'recebe_nome' => fn (): string => '<div class="centro-pedido__revela" data-quem-recebe'
                        . ($paraMim ? ' hidden' : '') . '>' . $desenho->campos('quem_recebe', [
                            'recebe_nome' => fn (): string => $campo(
                                'recebe_nome',
                                'COM_CENTRO_SITE_ACESSO_RECEBE_NOME',
                                'maxlength="150" required ' . DadoPessoal::ATRIBUTO
                            ),
                            'recebe_telefone' => fn (): string => $campo(
                                'recebe_telefone',
                                'COM_CENTRO_SITE_ACESSO_RECEBE_TELEFONE',
                                'type="tel" maxlength="30" required data-formato="telefone"'
                            ),
                        ]) . '</div>',
                    'recebe_telefone' => fn (): string => '',
                    'cpf' => fn (): string => $campo(
                        'cpf',
                        'COM_CENTRO_SITE_ACESSO_CPF',
                        'inputmode="numeric" maxlength="14" autocomplete="off" ' . DadoPessoal::ATRIBUTO,
                        'COM_CENTRO_SITE_ACESSO_CPF_DICA'
                    ),
                    'cracha' => fn (): string => $campo(
                        'cracha',
                        'COM_CENTRO_SITE_ACESSO_CRACHA',
                        'maxlength="30" required',
                        'COM_CENTRO_SITE_ACESSO_CRACHA_DICA'
                    ),
                ]),
            'acessos' => fn (): string => $this->loadTemplate('acessos'),
            'biosseguranca' => fn (): string => $this->loadTemplate('biosseguranca'),
        ]); ?>

        <?php // Armadilha para robôs (RN-23): fora da tela, fora do Tab e fora do leitor de tela. ?>
        <div aria-hidden="true" style="position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden">
            <label for="jform_site_web"><?php echo Text::_('COM_CENTRO_PEDIDO_ARMADILHA'); ?></label>
            <input type="text" name="jform[<?php echo PedidoDeAcesso::ARMADILHA; ?>]" id="jform_site_web"
                value="" tabindex="-1" autocomplete="off">
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-fill validate">
                <?php echo Text::_('COM_CENTRO_PEDIDO_ENVIAR'); ?></button>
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
