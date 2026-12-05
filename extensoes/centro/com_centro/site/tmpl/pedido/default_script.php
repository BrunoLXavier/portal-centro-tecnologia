<?php

/**
 * Scripts de "Pedir visita" e "Pedir evento". O showon do Joomla não acompanha os rádios desenhados à mão
 * (AGENTS.md, seção 15): os blocos que se abrem com Sim e os dados contábeis são abertos aqui.
 */

declare(strict_types=1);

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\MVC\View\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('form.validate')->addInlineScript(<<<'JS'
// RN-26 e RN-28: "Qual projeto?" e "Placa e modelo" só com Sim; fechado, o bloco não vai no envio.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-revela]').forEach((bloco) => {
        const opcoes = [...document.querySelectorAll(`input[name="jform[${bloco.dataset.revela}]"]`)];
        const mostrar = () => {
            const aberto = opcoes.some((opcao) => opcao.checked && opcao.value === '1');
            bloco.hidden = !aberto;
            bloco.querySelectorAll('input, textarea, select').forEach((campo) => { campo.disabled = !aberto; });
        };
        opcoes.forEach((opcao) => opcao.addEventListener('change', mostrar));
        mostrar();
    });
});

// RN-28: a alimentação marcada "pede dados contábeis" na lista abre o campo, com ou sem sala.
document.addEventListener('DOMContentLoaded', () => {
    const bloco = document.querySelector('[data-contabeis]');
    if (!bloco) {
        return;
    }
    const pedem = JSON.parse(bloco.dataset.contabeis || '[]').map(String);
    const campos = [...document.querySelectorAll('[name="jform[alimentacao_id]"]')];
    const mostrar = () => {
        const escolhida = campos.find((campo) => campo.tagName === 'SELECT' || campo.checked)?.value ?? '';
        const aberto = pedem.includes(escolhida);
        bloco.hidden = !aberto;
        bloco.querySelectorAll('textarea').forEach((campo) => { campo.disabled = !aberto; });
    };
    campos.forEach((campo) => campo.addEventListener('change', mostrar));
    mostrar();
});

// RN-48: com o início mais perto que o prazo, o aviso a mais aparece; não impede o envio.
document.addEventListener('DOMContentLoaded', () => {
    const inicio = document.getElementById('jform_inicio_em');
    const aviso = document.querySelector('[data-prazo-perto]');
    if (!inicio || !aviso) {
        return;
    }
    const prazo = Number(aviso.dataset.prazoPerto);
    const conferir = () => {
        const partes = /^(\d{2})\/(\d{2})\/(\d{4})/.exec(inicio.value);
        if (!partes) {
            aviso.hidden = true;
            return;
        }
        const hoje = new Date();
        hoje.setHours(0, 0, 0, 0);
        const dias = Math.round((new Date(partes[3], partes[2] - 1, partes[1]) - hoje) / 86400000);
        // Texto mudado pela administração (RN-121) vem no data-texto, com os marcadores de RN-122.
        aviso.textContent = aviso.dataset.texto
            ? aviso.dataset.texto.replace(/\{dias_ate_inicio\}/g, dias).replace(/\{prazo_dias\}/g, prazo)
            : Joomla.Text._('COM_CENTRO_PEDIDO_PRAZO_PERTO').replace('%1$d', dias).replace('%2$d', prazo);
        aviso.hidden = dias >= prazo || dias < 0;
    };
    inicio.addEventListener('change', conferir);
    conferir();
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

// Chamado 22: marca as salas que pedidos aprovados ocupam no período; só o gerente pode escolhê-las.
document.addEventListener('DOMContentLoaded', () => {
    const formulario = document.querySelector('[data-ocupacao]');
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
        const [inicio, fim] = ['jform_inicio_em', 'jform_fim_em'].map(valor);
        if (!inicio || !fim) {
            ultimas = {};
            mostrar(ultimas);
            return;
        }
        const endereco = new URL(formulario.dataset.ocupacao, window.location.href);
        endereco.searchParams.set('inicio_em', inicio);
        endereco.searchParams.set('fim_em', fim);
        fetch(endereco, { headers: { Accept: 'application/json' } })
            .then((resposta) => (resposta.ok ? resposta.json() : {}))
            .then((ocupadas) => { ultimas = ocupadas; mostrar(ultimas); })
            .catch(() => {});
    };
    ['jform_inicio_em', 'jform_fim_em'].forEach((id) => {
        document.getElementById(id)?.addEventListener('change', consultar);
    });
    salas.forEach((entrada) => entrada.addEventListener('change', () => mostrar(ultimas)));
    consultar();
});
JS);
Text::script('COM_CENTRO_PEDIDO_SALA_OCUPADA_AVISO');
Text::script('COM_CENTRO_PEDIDO_SALA_OCUPADA_GERENTE');
Text::script('COM_CENTRO_PEDIDO_PRAZO_PERTO');
