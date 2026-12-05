<?php

/**
 * "Pedir manutenção" (telas 2 e 3 do mockup da fase 2): o bloco Solicitante (RN-55), "O pedido" (RN-57) e
 * "Prioridade" (RN-58). "Por que é urgente?" abre só em Alta e Urgente, pelo script abaixo.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Manutencao\PedidoDeManutencao;
use Firjan\Component\Centro\Administrator\Dominio\Manutencao\Prioridade;
use Firjan\Component\Centro\Administrator\Dominio\Manutencao\TipoDeServico;
use Firjan\Component\Centro\Site\Helper\BlocoSolicitante;
use Firjan\Component\Centro\Site\Helper\Escolha;
use Firjan\Component\Centro\Site\Helper\FormularioDoSite;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Manutencao\HtmlView $this */

$recursos = $this->getDocument()->getWebAssetManager()->useScript('form.validate');
FormularioDoSite::usar($this->getDocument());
$valor = fn (string $nome): string => $this->escape($this->dados[$nome] ?? '');
$erro = fn (string $nome): string => isset($this->erros[$nome])
    ? '<div class="invalid-feedback d-block" id="erro-' . $nome . '">' . $this->escape($this->erros[$nome]) . '</div>'
    : '';
$classe = fn (string $nome): string => 'form-control' . (isset($this->erros[$nome]) ? ' is-invalid' : '');
$opcoes = static fn (array $casos, string $prefixo, bool $comDica): array => array_map(
    static fn ($caso): array => [
        'valor' => $caso->value,
        'texto' => Text::_($prefixo . strtoupper($caso->value)),
        'definicao' => $comDica ? Text::_($prefixo . strtoupper($caso->value) . '_DICA') : null,
    ],
    $casos
);
$tipos = $opcoes(TipoDeServico::cases(), 'COM_CENTRO_SITE_MANUTENCAO_TIPO_', true);
$prioridades = $opcoes(Prioridade::cases(), 'COM_CENTRO_SITE_MANUTENCAO_PRIORIDADE_', true);
$pedemJustificativa = array_values(array_map(
    static fn (Prioridade $prioridade): string => $prioridade->value,
    array_filter(Prioridade::cases(), static fn (Prioridade $prioridade): bool => $prioridade->pedeJustificativa())
));
$desenho = $this->desenho;
$solicitante = new BlocoSolicitante($this->dados, $this->erros, 'nome', 'COM_CENTRO_SITE_MANUTENCAO_QUEM_VE');
$recursos->addInlineScript(<<<'JS'
// RN-58: "Por que é urgente?" só em Alta e Urgente; fechado, o campo não vai no envio.
document.addEventListener('DOMContentLoaded', () => {
    const bloco = document.querySelector('[data-justificativa]');
    const campos = [...document.querySelectorAll('[name="jform[prioridade]"]')];
    const pedem = JSON.parse(bloco.dataset.justificativa);
    const mostrar = () => {
        const escolhida = campos.find((campo) => campo.tagName === 'SELECT' || campo.checked)?.value ?? '';
        bloco.hidden = !pedem.includes(escolhida);
        bloco.querySelectorAll('textarea').forEach((campo) => { campo.disabled = bloco.hidden; });
    };
    campos.forEach((campo) => campo.addEventListener('change', mostrar));
    mostrar();
});
JS);
?>
<div class="centro-pedido centro-manutencao">
    <h1><?php echo $this->desenho->textos()->linha('titulo', Text::_('COM_CENTRO_SITE_MANUTENCAO_TITULO')); ?></h1>
    <p class="centro-pedido__prazo"><?php echo $this->desenho->textos()->corpo(
        'introducao',
        Text::_('COM_CENTRO_SITE_MANUTENCAO_PARA_QUE'),
        'centro-pedido__prazo'
    ); ?></p>
    <form action="<?php echo Route::_('index.php?option=com_centro&task=manutencao.enviar'); ?>" method="post"
        id="centro-manutencao" class="form-validate" novalidate data-resumo>
        <?php echo $desenho->blocos([
            'solicitante' => fn (): string => $solicitante->html(
                $this->unidades,
                $this->cargos,
                $recursos,
                $desenho->comum('solicitante')
            ),
            'o_pedido' => fn (): string => $desenho->cabecalhoDoBloco(
                'o_pedido',
                Text::_('COM_CENTRO_SITE_MANUTENCAO_O_PEDIDO')
            )
                . $desenho->campos('o_pedido', [
                    'tipo' => fn (): string => Escolha::campo(
                        'tipo',
                        $desenho->texto('tipo', 'COM_CENTRO_SITE_MANUTENCAO_TIPO'),
                        $tipos,
                        $this->dados['tipo'] ?? '',
                        $desenho->vazio('tipo', ''),
                        $erro('tipo')
                    ),
                    'descricao' => fn (): string => '<div class="control-group"><label for="jform_descricao">'
                        . $desenho->rotulo('descricao', 'COM_CENTRO_SITE_MANUTENCAO_DESCRICAO')
                        . ($desenho->obrigatorio('descricao', true) ? ' *' : '') . '</label>'
                        . '<textarea class="' . $classe('descricao') . '" id="jform_descricao" name="jform[descricao]" '
                        . $desenho->atributos('descricao', 'rows="4" maxlength="5000" required') . '>'
                        . $valor('descricao') . '</textarea>' . $erro('descricao') . '</div>',
                    'equipamento' => fn (): string => '<div class="control-group"><label for="jform_equipamento">'
                        . $desenho->rotulo('equipamento', 'COM_CENTRO_SITE_MANUTENCAO_EQUIPAMENTO')
                        . ($desenho->obrigatorio('equipamento', false) ? ' *' : '') . '</label>'
                        . '<input type="text" class="' . $classe('equipamento') . '" id="jform_equipamento" '
                        . 'name="jform[equipamento]" ' . $desenho->atributos('equipamento', 'maxlength="255"')
                        . ' value="' . $valor('equipamento') . '" aria-describedby="equipamento-dica">'
                        . '<div class="form-text" id="equipamento-dica">'
                        . $desenho->ajuda('equipamento', 'COM_CENTRO_SITE_MANUTENCAO_EQUIPAMENTO_DICA') . '</div>'
                        . $erro('equipamento') . '</div>',
                ]),
            'prioridade' => fn (): string => $desenho->cabecalhoDoBloco(
                'prioridade',
                Text::_('COM_CENTRO_SITE_MANUTENCAO_PRIORIDADE')
            )
                . $desenho->campos('prioridade', [
                    'prioridade' => fn (): string => Escolha::campo(
                        'prioridade',
                        $desenho->texto('prioridade', 'COM_CENTRO_SITE_MANUTENCAO_NIVEL'),
                        $prioridades,
                        $this->dados['prioridade'] ?? '',
                        $desenho->vazio('prioridade', ''),
                        $erro('prioridade')
                    ),
                    'justificativa' => fn (): string => '<div class="centro-pedido__revela" data-justificativa="'
                        . $this->escape((string) json_encode($pedemJustificativa)) . '">'
                        . '<label for="jform_justificativa">'
                        . $desenho->rotulo('justificativa', 'COM_CENTRO_SITE_MANUTENCAO_JUSTIFICATIVA')
                        . ($desenho->obrigatorio('justificativa', false) ? ' *' : '') . '</label>'
                        . '<textarea class="' . $classe('justificativa') . '" id="jform_justificativa" '
                        . 'name="jform[justificativa]" '
                        . $desenho->atributos('justificativa', 'rows="3" maxlength="5000"')
                        . '>' . $valor('justificativa') . '</textarea>'
                        . '<div class="form-text">'
                        . $desenho->ajuda('justificativa', 'COM_CENTRO_SITE_MANUTENCAO_JUSTIFICATIVA_DICA') . '</div>'
                        . $erro('justificativa') . '</div>',
                ]),
        ]); ?>

        <?php // Armadilha para robôs (RN-23): fora da tela, fora do Tab e fora do leitor de tela. ?>
        <div aria-hidden="true" style="position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden">
            <label for="jform_site_web"><?php echo Text::_('COM_CENTRO_PEDIDO_ARMADILHA'); ?></label>
            <input type="text" name="jform[<?php echo PedidoDeManutencao::ARMADILHA; ?>]" id="jform_site_web"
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
