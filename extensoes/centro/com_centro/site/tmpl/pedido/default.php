<?php

/**
 * Tela 4: pedir visita (RF-12). Seleção para tudo, exceto nome e e-mail (RN-01). Tipo e sala em escolha única,
 * com a definição do tipo e as salas ocupadas marcadas pelo horário (chamados 20 e 22, mockup de 2026-12-04).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PedidoDeVisita;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Site\Helper\Escolha;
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

// Várias organizações (RN-05, chamado 58): com JavaScript, a lista vira "escolher e incluir", com × para tirar;
// sem ele, a seleção envia uma organização e o texto as demais.
document.addEventListener('DOMContentLoaded', () => {
    const bloco = document.querySelector('[data-organizacoes]');
    if (!bloco) {
        return;
    }
    const lista = bloco.querySelector('select');
    const incluir = bloco.querySelector('[data-incluir]');
    const escolhidas = bloco.querySelector('[data-escolhidas]');
    const tirar = (botao) => botao.addEventListener('click', () => botao.closest('li').remove());
    lista.removeAttribute('name');
    incluir.hidden = false;
    escolhidas.querySelectorAll('[data-tirar]').forEach(tirar);
    incluir.addEventListener('click', () => {
        const opcao = lista.selectedOptions[0];
        const ja = [...escolhidas.querySelectorAll('input')].some((campo) => campo.value === opcao?.value);
        if (!opcao || opcao.value === '' || ja) {
            return;
        }
        const item = document.createElement('li');
        item.textContent = opcao.textContent.trim() + ' ';
        const campo = Object.assign(document.createElement('input'), { type: 'hidden', value: opcao.value });
        campo.name = 'jform[organizacoes][]';
        const botao = Object.assign(document.createElement('button'), { type: 'button', textContent: '×' });
        botao.setAttribute('aria-label', bloco.dataset.tirar || 'Tirar');
        botao.dataset.tirar = '';
        item.append(campo, botao);
        escolhidas.append(item);
        tirar(botao);
        lista.value = '';
    });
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
 * Lista em linhas ou em seleção, conforme o tamanho (RN-06): Tipo, Objetivo, Unidade solicitante e Cargo
 * (chamados 20, 59, 60 e 64). Com $outra, termina com "Não está na lista" (RN-04).
 *
 * @param list<Opcao|array{valor: string, texto: string, definicao?: ?string}> $opcoes
 */
$escolha = function (string $nome, string $rotulo, array $opcoes, bool $outra = false) use ($erro): string {
    $linhas = array_map(static fn ($opcao): array => $opcao instanceof Opcao
        ? ['valor' => (string) $opcao->id, 'texto' => $opcao->nome, 'definicao' => $opcao->complemento]
        : $opcao, $opcoes);
    if ($outra) {
        $linhas[] = [
            'valor' => (string) PedidoDeVisita::NAO_ESTA_NA_LISTA,
            'texto' => Text::_('COM_CENTRO_NAO_ESTA_NA_LISTA'),
        ];
    }

    return Escolha::campo($nome, Text::_($rotulo), $linhas, (string) $this->form->getValue($nome), '', $erro($nome));
};
// Ficha da sala (RN-47): área e lugares; o endereço só quando a sala fica fora do Parque. Aparece na escolhida.
$fichaDaSala = function (int $sala): string {
    $detalhes = $this->detalhesDasSalas[$sala] ?? ['area' => null, 'lugares' => null, 'endereco' => ''];
    $medidas = array_filter([
        $detalhes['area'] === null ? '' : Text::sprintf('COM_CENTRO_SALA_AREA', $detalhes['area']),
        $detalhes['lugares'] === null ? '' : Text::plural('COM_CENTRO_SALA_LUGARES', $detalhes['lugares']),
    ]);
    $linhas = array_filter([implode(' · ', $medidas), $detalhes['endereco']]);

    return $linhas === [] ? '' : '<small class="sala__ficha">'
        . implode('<br>', array_map($this->escape(...), $linhas)) . '</small>';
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
        <?php $escolhidas = array_map('intval', (array) $this->form->getValue('organizacoes', null, [])); ?>
        <div class="control-group organizacoes" data-organizacoes
            data-tirar="<?php echo Text::_('COM_CENTRO_PEDIDO_TIRAR'); ?>">
            <label for="jform_organizacoes"><?php echo Text::_('COM_CENTRO_PEDIDO_ORGANIZACOES'); ?> *</label>
            <div class="organizacoes__incluir">
                <select class="form-select" id="jform_organizacoes" name="jform[organizacoes][]">
                    <option value=""><?php echo Text::_('COM_CENTRO_PEDIDO_ESCOLHA_NA_LISTA'); ?></option>
                    <?php foreach ($this->organizacoes as $organizacao) : ?>
                        <option value="<?php echo (int) $organizacao->id; ?>">
                            <?php echo $this->escape($organizacao->nome); ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="btn btn-outline-primary" data-incluir hidden>
                    <?php echo Text::_('COM_CENTRO_PEDIDO_INCLUIR'); ?></button>
            </div>
            <ul class="organizacoes__escolhidas" data-escolhidas>
                <?php foreach ($this->organizacoes as $organizacao) : ?>
                    <?php if (in_array((int) $organizacao->id, $escolhidas, true)) : ?>
                        <li><?php echo $this->escape($organizacao->nome); ?>
                            <input type="hidden" name="jform[organizacoes][]"
                                value="<?php echo (int) $organizacao->id; ?>">
                            <button type="button" data-tirar
                                aria-label="<?php echo Text::_('COM_CENTRO_PEDIDO_TIRAR'); ?>">×</button>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
            <?php echo $erro('organizacoes'); ?>
        </div>
        <div class="control-group">
            <label for="jform_organizacoes_texto">
                <?php echo Text::_('COM_CENTRO_PEDIDO_ORGANIZACOES_TEXTO'); ?></label>
            <textarea class="form-control" id="jform_organizacoes_texto" name="jform[organizacoes_texto]" rows="2"
                aria-describedby="organizacoes-dica"><?php
                echo $this->escape((string) $this->form->getValue('organizacoes_texto')); ?></textarea>
            <div class="form-text" id="organizacoes-dica">
                <?php echo Text::_('COM_CENTRO_PEDIDO_ORGANIZACOES_DICA'); ?></div>
            <?php echo $erro('organizacoes_texto'); ?>
        </div>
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
                    <span class="escolha__texto escolha__nome"><?php echo $this->escape($rotuloDaSala($sala)); ?>
                        <?php echo $fichaDaSala((int) $sala->id); ?></span>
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
        <?php echo $escolha('unidade_id', 'COM_CENTRO_PEDIDO_UNIDADE', $this->unidades); ?>

        <h2><?php echo Text::_('COM_CENTRO_PEDIDO_QUEM_PEDE'); ?></h2>
        <?php echo $campo('demandante') . $escolha('cargo_id', 'COM_CENTRO_PEDIDO_CARGO', $this->cargos); ?>
        <?php echo $campo('email'); ?>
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
