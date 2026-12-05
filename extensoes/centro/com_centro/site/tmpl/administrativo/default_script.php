<?php

/**
 * RN-107: o tipo escolhido liga o seu caminho e desliga os outros; dentro do caminho, os desvios do Forms
 * (data-mostra-se="campo=valor|valor") aparecem só com a resposta que os abre. Desligado, o campo não vai no envio.
 * RN-134 e RN-137: a Coordenação mostra só as da unidade escolhida (com "Outra", todas) e some sem nenhuma; o Centro
 * de custo mostra os ligados à coordenação ou à unidade (um só já vem marcado; nenhum, a lista inteira). O servidor
 * confere de novo.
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
    const filtrarCoordenacoes = (unidade) => {
        const bloco = formulario.querySelector('[data-coordenacoes]');
        if (!bloco) {
            return '';
        }
        const todas = unidade === '' || unidade === 'outra';
        let visiveis = 0;
        bloco.querySelectorAll('[data-unidades]').forEach((item) => {
            const mostra = todas || item.dataset.unidades.split(' ').includes(unidade);
            const entrada = item.matches('option') ? item : item.querySelector('input');
            item.hidden = !mostra;
            entrada.disabled = !mostra;
            if (!mostra) {
                entrada.checked = false;
                entrada.selected = false;
            }
            visiveis += mostra ? 1 : 0;
        });
        bloco.hidden = visiveis === 0;
        bloco.querySelectorAll('select').forEach((lista) => { lista.disabled = visiveis === 0; });
        return bloco.querySelector('input:checked')?.value ?? bloco.querySelector('select')?.value ?? '';
    };
    const filtrarCentros = (unidade, coordenacao) => {
        formulario.querySelectorAll('select[name="jform[caminho][centro_custo]"]').forEach((lista) => {
            const opcoes = [...lista.options].filter((opcao) => opcao.value !== '');
            // RN-137, como no servidor (OpcoesDoAdministrativo::idsPara): os da coordenação; sem nenhum, os da unidade.
            const todas = unidade === '' || unidade === 'outra';
            const daCoordenacao = (opcao) => JSON.parse(opcao.dataset.coordenacoes || '[]')
                .some(([doGestor, nome]) => nome === coordenacao && (todas || String(doGestor) === unidade));
            const daUnidade = (opcao) => !todas && (opcao.dataset.unidades || '').split(' ').includes(unidade);
            const pelaCoordenacao = coordenacao !== '' ? opcoes.filter(daCoordenacao) : [];
            const ligadas = pelaCoordenacao.length > 0 ? pelaCoordenacao : opcoes.filter(daUnidade);
            const mostradas = ligadas.length > 0 ? ligadas : opcoes;
            opcoes.forEach((opcao) => {
                const mostra = mostradas.includes(opcao);
                opcao.hidden = !mostra;
                opcao.disabled = !mostra;
                if (!mostra && opcao.selected) {
                    lista.value = '';
                }
            });
            // O que o script marcou sozinho sai quando deixa de ser o único ligado; o que a pessoa escolheu fica.
            if (lista.dataset.marcadoPeloScript && lista.value === lista.dataset.marcadoPeloScript) {
                lista.value = '';
            }
            delete lista.dataset.marcadoPeloScript;
            if (ligadas.length === 1 && lista.value === '') {
                lista.value = ligadas[0].value;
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
