<?php

/**
 * Cartões de visitantes (RN-98, RN-99): adicionar e remover cartões e "Colar lista", uma pessoa por linha,
 * "nome; e-mail". Linha sem e-mail válido fica no texto para corrigir.
 */

declare(strict_types=1);

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Pedido\HtmlView $this */

$aviso = json_encode(Text::_('COM_CENTRO_VISITANTES_COLAR_SOBRARAM'));
$this->getDocument()->getWebAssetManager()->addInlineScript(<<<JS
document.addEventListener('DOMContentLoaded', () => {
    const lista = document.querySelector('[data-visitantes]');
    const modelo = document.querySelector('[data-modelo-visitante]');
    if (!lista || !modelo) return;
    let proximo = Number(lista.dataset.proximo || 0);
    const novo = (nome = '', email = '') => {
        const html = modelo.innerHTML.replaceAll('__N__', String(proximo++));
        lista.insertAdjacentHTML('beforeend', html);
        const cartao = lista.lastElementChild;
        cartao.querySelector('[name$="[nome]"]').value = nome;
        cartao.querySelector('[name$="[email]"]').value = email;
        return cartao;
    };
    lista.addEventListener('click', (evento) => {
        if (evento.target.matches('[data-remover-visitante]')) evento.target.closest('[data-visitante]').remove();
    });
    document.querySelector('[data-adicionar-visitante]').addEventListener('click', () => {
        novo().querySelector('input:not([type=hidden])').focus();
    });
    const colar = document.querySelector('[data-colar]');
    document.querySelector('[data-abrir-colar]').addEventListener('click', () => { colar.hidden = !colar.hidden; });
    document.querySelector('[data-colar-adicionar]').addEventListener('click', () => {
        const texto = colar.querySelector('textarea');
        const sobra = [];
        texto.value.split(/\\r?\\n/).forEach((linha) => {
            if (linha.trim() === '') return;
            const [nome, email = ''] = linha.split(/[;\\t]/).map((parte) => parte.trim());
            if (nome && /^[^@\\s]+@[^@\\s]+\\.[^@\\s]+$/.test(email)) novo(nome, email); else sobra.push(linha);
        });
        texto.value = sobra.join('\\n');
        colar.querySelector('[data-colar-aviso]').textContent = sobra.length ? {$aviso} : '';
        if (!sobra.length) colar.hidden = true;
    });
});
JS);
