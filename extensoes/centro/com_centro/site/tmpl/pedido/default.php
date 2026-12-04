<?php

/**
 * Tela 4: pedir visita (RF-12). Seleção para tudo, exceto nome e e-mail (RN-01). Tipo e sala em escolha única,
 * com a definição do tipo e as salas ocupadas marcadas pelo horário (chamados 20 e 22, mockup de 2026-12-04).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PedidoDeVisita;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Pedido\HtmlView $this */

// O fim só oferece horários depois do início (RN-13, chamado 19); o servidor confere de novo.
$this->getDocument()->getWebAssetManager()->useScript('form.validate')->addInlineScript(<<<'JS'
document.addEventListener('DOMContentLoaded', () => {
    const inicio = document.getElementById('jform_inicio');
    const fim = document.getElementById('jform_fim');
    if (!inicio || !fim) {
        return;
    }
    const ajustar = () => {
        [...fim.options].forEach((opcao) => {
            opcao.disabled = opcao.value !== '' && inicio.value !== '' && opcao.value <= inicio.value;
        });
        if (fim.selectedOptions[0]?.disabled) {
            fim.value = '';
        }
    };
    inicio.addEventListener('change', ajustar);
    ajustar();
});

// Objetivo em linhas (chamado 64): o texto só aparece com "Não está na lista" (RN-04).
document.addEventListener('DOMContentLoaded', () => {
    const texto = document.getElementById('jform_objetivo_texto')?.closest('.control-group');
    const opcoes = [...document.querySelectorAll('input[name="jform[objetivo_id]"]')];
    if (!texto || opcoes.length === 0) {
        return;
    }
    const mostrar = () => {
        texto.classList.toggle('hidden', !opcoes.some((opcao) => opcao.checked && opcao.value === '-1'));
    };
    opcoes.forEach((opcao) => opcao.addEventListener('change', mostrar));
    mostrar();
});

// Chamado 22: marca as salas que visitas aprovadas ocupam no horário; só o gerente pode escolhê-las.
document.addEventListener('DOMContentLoaded', () => {
    const formulario = document.getElementById('centro-pedido');
    const salas = [...document.querySelectorAll('input[name="jform[sala_id]"]')];
    const aviso = document.getElementById('aviso-sala');
    if (!formulario || salas.length === 0 || !aviso) {
        return;
    }
    const gerente = formulario.dataset.gerente === '1';
    const valor = (id) => document.getElementById(id)?.value ?? '';
    const nome = (entrada) => entrada.closest('label').querySelector('.escolha__nome').textContent;
    const mostrar = (ocupadas) => {
        let desmarcada = null;
        salas.forEach((entrada) => {
            const texto = ocupadas[entrada.value] ?? '';
            const linha = entrada.closest('label');
            linha.classList.toggle('ocupada', texto !== '');
            linha.querySelector('.escolha__ocupada').textContent = texto;
            entrada.disabled = texto !== '' && !gerente;
            if (entrada.disabled && entrada.checked) {
                entrada.checked = false;
                desmarcada = entrada;
            }
        });
        if (desmarcada) {
            salas.find((entrada) => entrada.value === '').checked = true;
        }
        const escolhida = salas.find((entrada) => entrada.checked && entrada.value !== '');
        if (desmarcada) {
            aviso.textContent = Joomla.Text._('COM_CENTRO_PEDIDO_SALA_OCUPADA_AVISO').replace('%s', nome(desmarcada));
        } else if (gerente && escolhida && ocupadas[escolhida.value]) {
            aviso.textContent = Joomla.Text._('COM_CENTRO_PEDIDO_SALA_OCUPADA_GERENTE').replace('%s', nome(escolhida));
        } else {
            aviso.textContent = '';
        }
    };
    let ultimas = {};
    const consultar = () => {
        const [data, inicio, fim] = ['jform_data', 'jform_inicio', 'jform_fim'].map(valor);
        if (!data || !inicio || !fim) {
            ultimas = {};
            mostrar(ultimas);
            return;
        }
        const endereco = new URL(formulario.dataset.ocupacao, window.location.href);
        Object.entries({ data, inicio, fim }).forEach(([chave, texto]) => endereco.searchParams.set(chave, texto));
        fetch(endereco, { headers: { Accept: 'application/json' } })
            .then((resposta) => (resposta.ok ? resposta.json() : {}))
            .then((ocupadas) => { ultimas = ocupadas; mostrar(ultimas); })
            .catch(() => {});
    };
    ['jform_data', 'jform_inicio', 'jform_fim'].forEach((id) => {
        document.getElementById(id)?.addEventListener('change', consultar);
    });
    salas.forEach((entrada) => entrada.addEventListener('change', () => mostrar(ultimas)));
    consultar();
});
JS);
Text::script('COM_CENTRO_PEDIDO_SALA_OCUPADA_AVISO');
Text::script('COM_CENTRO_PEDIDO_SALA_OCUPADA_GERENTE');
$erro = fn (string $nome): string => isset($this->erros[$nome])
    ? '<div class="invalid-feedback d-block" id="erro-' . $nome . '">' . $this->escape($this->erros[$nome]) . '</div>'
    : '';
$campo = fn (string $nome): string => $this->form->renderField($nome) . $erro($nome);
$marcado = fn (string $nome, string $valor): string
    => (string) $this->form->getValue($nome) === $valor ? ' checked' : '';
/**
 * Escolha única em linhas, com a definição de cada opção (o complemento da lista, editável no painel): Tipo e
 * Objetivo (chamados 20 e 64). Com $outra, termina com "Não está na lista" (RN-04).
 *
 * @param list<Opcao> $opcoes
 */
$escolha = function (string $nome, string $legenda, array $opcoes, bool $outra = false) use ($marcado, $erro): string {
    $linhas = $outra ? array_merge($opcoes, [null]) : $opcoes;
    $html = '<fieldset class="escolha"><legend>' . Text::_($legenda) . ' *</legend>';
    foreach ($linhas as $opcao) {
        $valor = $opcao === null ? (string) PedidoDeVisita::NAO_ESTA_NA_LISTA : (string) $opcao->id;
        $texto = $opcao === null ? Text::_('COM_CENTRO_NAO_ESTA_NA_LISTA') : $this->escape($opcao->nome);
        $definicao = $opcao?->complemento === null ? ''
            : '<small class="escolha__definicao">' . $this->escape($opcao->complemento) . '</small>';
        $html .= '<label class="escolha__item"><input type="radio" name="jform[' . $nome . ']" value="' . $valor
            . '" required' . $marcado($nome, $valor) . '><span class="escolha__texto">' . $texto . $definicao
            . '</span></label>';
    }

    return $html . $erro($nome) . '</fieldset>';
};
$rotuloDaSala = static fn (Opcao $sala): string
    => $sala->complemento === null ? $sala->nome : "{$sala->nome}, {$sala->complemento}";
?>
<div class="centro-pedido">
    <h1><?php echo Text::_('COM_CENTRO_PEDIDO_TITULO'); ?></h1>
    <p><?php echo Text::_('COM_CENTRO_PEDIDO_INTRO'); ?></p>
    <form action="<?php echo Route::_('index.php?option=com_centro&task=pedido.enviar'); ?>" method="post"
        id="centro-pedido" class="form-validate" novalidate data-gerente="<?php echo $this->ehGerente ? '1' : '0'; ?>"
        data-ocupacao="<?php echo Uri::base(); ?>index.php?option=com_centro&amp;task=pedido.ocupacao">
        <h2><?php echo Text::_('COM_CENTRO_PEDIDO_A_VISITA'); ?></h2>
        <?php echo $campo('data'); ?>
        <div class="row">
            <div class="col-6"><?php echo $campo('inicio'); ?></div>
            <div class="col-6"><?php echo $campo('fim'); ?></div>
        </div>
        <?php echo $escolha('tipo_id', 'COM_CENTRO_PEDIDO_TIPO', $this->tipos); ?>
        <?php echo $campo('organizacao_id') . $campo('organizacao_texto'); ?>
        <?php echo $escolha('objetivo_id', 'COM_CENTRO_PEDIDO_OBJETIVO', $this->objetivos, true); ?>
        <?php echo $campo('objetivo_texto'); ?>
        <fieldset class="escolha">
            <legend><?php echo Text::_('COM_CENTRO_PEDIDO_SALA'); ?></legend>
            <label class="escolha__item">
                <input type="radio" name="jform[sala_id]" value=""<?php echo $marcado('sala_id', ''); ?>>
                <span class="escolha__texto escolha__nome"><?php echo Text::_('COM_CENTRO_SEM_PREFERENCIA'); ?></span>
                <span class="escolha__ocupada"></span>
            </label>
            <?php foreach ($this->salas as $sala) : ?>
                <label class="escolha__item">
                    <input type="radio" name="jform[sala_id]" value="<?php echo (int) $sala->id; ?>"
                        <?php echo $marcado('sala_id', (string) $sala->id); ?>>
                    <span class="escolha__texto escolha__nome"><?php echo $this->escape($rotuloDaSala($sala)); ?></span>
                    <span class="escolha__ocupada"></span>
                </label>
            <?php endforeach; ?>
            <p class="escolha__aviso" id="aviso-sala" aria-live="polite"></p>
            <?php echo $erro('sala_id'); ?>
        </fieldset>
        <?php if ($this->conflitos !== []) : ?>
            <div class="alert alert-warning" role="alert">
                <?php foreach ($this->conflitos as $visita) : ?>
                    <p class="mb-1"><?php echo $this->escape(Text::sprintf(
                        'COM_CENTRO_PEDIDO_CONFLITO',
                        $visita['sala'],
                        $visita['inicio'],
                        $visita['fim']
                    )); ?></p>
                <?php endforeach; ?>
                <p class="mb-2"><?php echo Text::_('COM_CENTRO_PEDIDO_CONFLITO_PODE_ENVIAR'); ?></p>
                <button type="submit" class="btn btn-warning" name="jform[enviar_mesmo_assim]" value="1">
                    <?php echo Text::_('COM_CENTRO_PEDIDO_ENVIAR_MESMO_ASSIM'); ?></button>
            </div>
        <?php endif; ?>
        <?php echo $campo('unidade_id'); ?>

        <h2><?php echo Text::_('COM_CENTRO_PEDIDO_QUEM_PEDE'); ?></h2>
        <?php echo $campo('demandante') . $campo('cargo_id') . $campo('email'); ?>
        <p class="small"><?php echo Text::_('COM_CENTRO_PEDIDO_DADOS_SO_ADMINISTRACAO'); ?></p>

        <?php // Armadilha para robôs (RN-23): fora da tela, fora do Tab e fora do leitor de tela. ?>
        <div aria-hidden="true" style="position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden">
            <label for="jform_site_web"><?php echo Text::_('COM_CENTRO_PEDIDO_ARMADILHA'); ?></label>
            <input type="text" name="jform[site_web]" id="jform_site_web" value="" tabindex="-1" autocomplete="off">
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
