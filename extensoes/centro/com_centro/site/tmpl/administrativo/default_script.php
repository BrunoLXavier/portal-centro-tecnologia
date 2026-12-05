<?php

/**
 * RN-107: o tipo escolhido liga o seu caminho e desliga os outros; dentro do caminho, os desvios do Forms
 * (data-mostra-se="campo=valor|valor") aparecem só com a resposta que os abre. Desligado, o campo não vai no envio.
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
    const atualizar = () => {
        const tipo = formulario.querySelector('input[name="jform[tipo]"]:checked')?.value || '';
        formulario.querySelectorAll('[data-caminho]').forEach((caminho) => {
            const ativo = caminho.dataset.caminho === tipo;
            caminho.hidden = !ativo;
            caminho.disabled = !ativo;
            caminho.querySelectorAll('[data-mostra-se]').forEach((bloco) => {
                const [campo, valores] = bloco.dataset.mostraSe.split('=');
                const mostra = valores.split('|').includes(valorDe(caminho, campo));
                bloco.hidden = !mostra;
                bloco.querySelectorAll('input, select, textarea').forEach((entrada) => { entrada.disabled = !mostra; });
            });
        });
    };
    formulario.addEventListener('change', atualizar);
    atualizar();
});
JS);
