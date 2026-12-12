<?php

/**
 * RN-107: o tipo escolhido liga o seu caminho e desliga os outros; dentro do caminho, os desvios do Forms
 * (data-mostra-se="campo=valor|valor") aparecem só com a resposta que os abre. Desligado, o campo não vai no envio.
 * RN-134 e RN-137: a Coordenação mostra só as da unidade escolhida (com "Outra", todas) e some sem nenhuma; o Centro
 * de custo mostra os ligados à coordenação ou à unidade (um só já vem marcado; nenhum, a lista inteira). O servidor
 * confere de novo. As seleções têm busca: o filtro passa pelo formulario-site.js (PEN-011).
 */

declare(strict_types=1);

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\WebAsset\WebAssetManager $recursos */

$recursos->addInlineScript(<<<'JS'
document.addEventListener('DOMContentLoaded', () => {
    const formulario = document.getElementById('centro-administrativo');
    const valorDe = (caminho, campo) => {
        const nome = `jform[caminho][${campo}]`;
        const marcado = caminho.querySelector(`input[name="${nome}"]:checked`);
        const lista = caminho.querySelector(`select[name="${nome}"]`);
        return marcado ? marcado.value : (lista ? lista.value : '');
    };
    const unidadeAtual = () => formulario.querySelector('input[name="jform[unidade_id]"]:checked')?.value
        ?? formulario.querySelector('select[name="jform[unidade_id]"]')?.value ?? '';
    const { opcoes: opcoesDe, filtrarOpcoes, escolher } = window.CentroFormulario;
    const filtrarCoordenacoes = (unidade) => {
        const bloco = formulario.querySelector('[data-coordenacoes]');
        if (!bloco) {
            return '';
        }
        const todas = unidade === '' || unidade === 'outra';
        const daUnidade = (item) => todas || item.dataset.unidades.split(' ').includes(unidade);
        const lista = bloco.querySelector('select');
        let visiveis = 0;
        if (lista) {
            // PEN-011: a seleção tem busca; o filtro passa pelo formulario-site.js.
            filtrarOpcoes(lista, daUnidade);
            visiveis = lista.options.length - 1;
        }
        bloco.querySelectorAll('label[data-unidades]').forEach((item) => {
            const mostra = daUnidade(item);
            const entrada = item.querySelector('input');
            item.hidden = !mostra;
            entrada.disabled = !mostra;
            if (!mostra) {
                entrada.checked = false;
            }
            visiveis += mostra ? 1 : 0;
        });
        bloco.hidden = visiveis === 0;
        if (lista) {
            lista.disabled = visiveis === 0;
        }
        return bloco.querySelector('input:checked')?.value ?? lista?.value ?? '';
    };
    const filtrarCentros = (unidade, coordenacao) => {
        formulario.querySelectorAll('select[name="jform[caminho][centro_custo]"]').forEach((lista) => {
            const opcoes = opcoesDe(lista).filter((opcao) => opcao.value !== '');
            // RN-137, como no servidor (OpcoesDoAdministrativo::idsPara): os da coordenação; sem nenhum, os da unidade.
            const todas = unidade === '' || unidade === 'outra';
            const daCoordenacao = (opcao) => (opcao.dataset.coordenacoes || '').split(' ').includes(coordenacao);
            const daUnidade = (opcao) => !todas && (opcao.dataset.unidades || '').split(' ').includes(unidade);
            const pelaCoordenacao = coordenacao !== '' ? opcoes.filter(daCoordenacao) : [];
            const ligadas = pelaCoordenacao.length > 0 ? pelaCoordenacao : opcoes.filter(daUnidade);
            const mostradas = ligadas.length > 0 ? ligadas : opcoes;
            filtrarOpcoes(lista, (opcao) => mostradas.includes(opcao));
            // O que o script marcou sozinho sai quando deixa de ser o único ligado; o que a pessoa escolheu fica.
            if (lista.dataset.marcadoPeloScript && lista.value === lista.dataset.marcadoPeloScript) {
                escolher(lista, '');
            }
            delete lista.dataset.marcadoPeloScript;
            if (ligadas.length === 1 && lista.value === '') {
                escolher(lista, ligadas[0].value);
                lista.dataset.marcadoPeloScript = lista.value;
            }
        });
    };
    const atualizar = () => {
        const unidade = unidadeAtual();
        filtrarCentros(unidade, filtrarCoordenacoes(unidade));
        const tipo = formulario.querySelector('input[name="jform[tipo]"]:checked')?.value || '';
        formulario.querySelectorAll('[data-caminho]').forEach((caminho) => {
            const ativo = caminho.dataset.caminho === tipo;
            caminho.hidden = !ativo;
            caminho.disabled = !ativo;
            caminho.querySelectorAll('[data-mostra-se]').forEach((bloco) => {
                const [campo, valores] = bloco.dataset.mostraSe.split('=');
                // Desvio dentro de desvio: escondido o de fora, o de dentro também fica (vêm em ordem no documento).
                const pai = bloco.parentElement.closest('[data-mostra-se]');
                const mostra = valores.split('|').includes(valorDe(caminho, campo)) && !(pai && pai.hidden);
                bloco.hidden = !mostra;
                bloco.querySelectorAll('input, select, textarea').forEach((entrada) => { entrada.disabled = !mostra; });
            });
        });
    };
    formulario.addEventListener('change', atualizar);
    atualizar();
});
JS);
