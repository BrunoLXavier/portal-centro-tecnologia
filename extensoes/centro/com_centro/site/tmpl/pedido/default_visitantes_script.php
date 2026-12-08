<?php

/**
 * Cartões de visitantes (RN-98, RN-99): adicionar e remover cartões e "Colar lista", uma pessoa por linha,
 * "nome; e-mail; organização". Linha sem e-mail válido fica no texto para corrigir. RN-182: com organizações no
 * pedido, a Organização de cada cartão vira a seleção delas (com uma só, ela já vem marcada); sem, fica o texto.
 */

declare(strict_types=1);

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Pedido\HtmlView $this */

$aviso = json_encode(Text::_('COM_CENTRO_VISITANTES_COLAR_SOBRARAM'));
$semOrganizacao = json_encode(Text::_('COM_CENTRO_VISITANTE_SEM_ORGANIZACAO'));
$this->getDocument()->getWebAssetManager()->addInlineScript(<<<JS
document.addEventListener('DOMContentLoaded', () => {
    const lista = document.querySelector('[data-visitantes]');
    const modelo = document.querySelector('[data-modelo-visitante]');
    if (!lista || !modelo) return;
    let proximo = Number(lista.dataset.proximo || 0);
    const simples = (texto) => texto.normalize('NFD').replace(/[\\u0300-\\u036f]/g, '').toLowerCase().trim();
    // As organizações do bloco Organizações: as escolhidas na lista e as de "Quais organizações?", na ordem.
    const doPedido = () => {
        const escolhas = document.getElementById('jform_organizacoes');
        if (!escolhas) return [];
        const nomes = [...escolhas.selectedOptions].filter((opcao) => opcao.value !== 'outro')
            .map((opcao) => opcao.textContent.trim());
        const digitadas = document.getElementById('jform_organizacoes_texto');
        if (digitadas && !digitadas.disabled) {
            nomes.push(...digitadas.value.split(/\\r?\\n/).map((linha) => linha.trim()).filter(Boolean));
        }
        return [...new Set(nomes)];
    };
    const ligarOrganizacao = (grupo, nomes) => {
        const texto = grupo.querySelector('input');
        const escolha = grupo.querySelector('select');
        const atual = escolha.disabled ? texto.value.trim() : escolha.value;
        const usar = nomes.length > 0;
        texto.disabled = usar;
        texto.hidden = usar;
        escolha.disabled = !usar;
        escolha.hidden = !usar;
        grupo.querySelector('label').htmlFor = usar ? escolha.id : texto.id;
        if (!usar) {
            texto.value = atual;
            return;
        }
        const opcoes = atual && !nomes.includes(atual) ? [...nomes, atual] : nomes;
        escolha.replaceChildren(new Option({$semOrganizacao}, ''), ...opcoes.map((nome) => new Option(nome, nome)));
        escolha.value = atual || (nomes.length === 1 ? nomes[0] : '');
    };
    const ligarOrganizacoes = () => {
        const nomes = doPedido();
        lista.querySelectorAll('[data-organizacao]').forEach((grupo) => ligarOrganizacao(grupo, nomes));
    };
    // Depois do formulario-site.js, que liga e desliga "Quais organizações?".
    document.addEventListener('change', () => setTimeout(ligarOrganizacoes));
    document.getElementById('jform_organizacoes_texto')?.addEventListener('input', ligarOrganizacoes);
    const novo = (nome = '', email = '', organizacao = '') => {
        const html = modelo.innerHTML.replaceAll('__N__', String(proximo++));
        lista.insertAdjacentHTML('beforeend', html);
        const cartao = lista.lastElementChild;
        cartao.querySelector('[name$="[nome]"]').value = nome;
        cartao.querySelector('[name$="[email]"]').value = email;
        const nomes = doPedido();
        const grupo = cartao.querySelector('[data-organizacao]');
        if (grupo) {
            // Ligada pelo nome sem acento e sem maiúsculas; sem par, fica como veio.
            grupo.querySelector('input').value = nomes.find((nome) => simples(nome) === simples(organizacao))
                || organizacao;
            ligarOrganizacao(grupo, nomes);
        }
        return cartao;
    };
    setTimeout(ligarOrganizacoes);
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
            const [nome, email = '', organizacao = ''] = linha.split(/[;\\t]/).map((parte) => parte.trim());
            if (nome && /^[^@\\s]+@[^@\\s]+\\.[^@\\s]+$/.test(email)) novo(nome, email, organizacao);
            else sobra.push(linha);
        });
        texto.value = sobra.join('\\n');
        colar.querySelector('[data-colar-aviso]').textContent = sobra.length ? {$aviso} : '';
        if (!sobra.length) colar.hidden = true;
    });
});
JS);
