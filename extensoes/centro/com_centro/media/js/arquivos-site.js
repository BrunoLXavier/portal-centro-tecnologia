/**
 * Um cartão por documento (RN-161, chamado 115). Em cada [data-cartao-arquivo], o campo de arquivo ganha a área de
 * escolher ou arrastar, a lista dos escolhidos com Tirar e o estado no canto. Escolher de novo soma aos que já estão,
 * até o máximo do cartão (data-maximo); arquivo acima de data-megabytes é recusado na hora. O servidor confere tudo
 * de novo. O PDF gerado de um modelo (modelo-site.js, oculto jform[gerados]) conta como arquivo.
 */
(() => {
  'use strict';

  const texto = (chave) => Joomla.Text._('COM_CENTRO_SITE_ARQUIVOS_' + chave);
  const MEGABYTE = 1024 * 1024;
  const criar = (tag, classe, conteudo) => {
    const el = document.createElement(tag);
    el.className = classe;
    if (conteudo) {
      el.textContent = conteudo;
    }
    return el;
  };
  const tamanho = (bytes) => (bytes < MEGABYTE ? Math.max(1, Math.round(bytes / 1024)) + ' KB'
    : (bytes / MEGABYTE).toFixed(1).replace('.', ',') + ' MB');

  const preparar = (cartao) => {
    const entrada = cartao.querySelector('input[type="file"]');
    if (!entrada || cartao.dataset.pronto || typeof DataTransfer !== 'function') {
      return;
    }
    cartao.dataset.pronto = '1';
    const maximo = Number(cartao.dataset.maximo || 0);
    const limite = Number(cartao.dataset.megabytes || 0) * MEGABYTE;
    let escolhidos = [];

    const estado = criar('span', 'cartao-arquivo__estado');
    const zona = criar('div', 'cartao-arquivo__zona');
    const botao = criar('button', 'btn btn-outline-primary', texto('ESCOLHER'));
    botao.type = 'button';
    zona.append(botao, criar('span', '', texto('ARRASTE')));
    const aviso = criar('div', 'cartao-arquivo__aviso');
    aviso.setAttribute('aria-live', 'polite');
    const lista = criar('ul', 'cartao-arquivo__lista');
    entrada.classList.add('visually-hidden');
    entrada.tabIndex = -1;
    entrada.after(zona, aviso, lista);
    cartao.prepend(estado);

    const gerados = () => cartao.querySelectorAll('input[name^="jform[gerados]"]').length;
    // Só muda o texto quando ele muda: o observador abaixo veria a própria troca e não pararia.
    const mostrarEstado = () => {
      const total = escolhidos.length + gerados();
      const obrigatorio = entrada.required || entrada.dataset.eraObrigatorio === '1';
      const novo = total > 0 ? '✓ ' + (total === 1 ? texto('UM') : texto('VARIOS').replace('%d', total))
        : (obrigatorio ? texto('OBRIGATORIO') : '');
      if (estado.textContent !== novo) {
        estado.textContent = novo;
      }
      estado.classList.toggle('cartao-arquivo__estado--ok', total > 0);
    };
    const mostrar = () => {
      const transferencia = new DataTransfer();
      escolhidos.forEach((arquivo) => transferencia.items.add(arquivo));
      entrada.files = transferencia.files;
      lista.replaceChildren(...escolhidos.map((arquivo, posicao) => {
        const item = criar('li', 'cartao-arquivo__item');
        const tirar = criar('button', 'btn btn-link', texto('TIRAR'));
        tirar.type = 'button';
        tirar.addEventListener('click', () => {
          escolhidos.splice(posicao, 1);
          aviso.textContent = '';
          mostrar();
          botao.focus();
        });
        item.append(criar('b', '', arquivo.name), criar('span', '', tamanho(arquivo.size)), tirar);
        return item;
      }));
      mostrarEstado();
    };
    const somar = (novos) => {
      const recusas = [];
      for (const arquivo of novos) {
        if (escolhidos.some((outro) => outro.name === arquivo.name && outro.size === arquivo.size)) {
          continue;
        }
        if (limite > 0 && arquivo.size > limite) {
          recusas.push(texto('GRANDE').replace('%s', arquivo.name).replace('%d', limite / MEGABYTE));
          continue;
        }
        if (!entrada.multiple) {
          escolhidos = [];
        }
        if (maximo > 0 && escolhidos.length + gerados() >= maximo) {
          recusas.push(texto('MAXIMO').replace('%d', maximo));
          break;
        }
        escolhidos.push(arquivo);
      }
      aviso.textContent = recusas.join(' ');
      mostrar();
    };

    // O navegador troca a seleção a cada escolha; a lista guarda as anteriores e as devolve ao campo.
    entrada.addEventListener('change', () => somar([...entrada.files]));
    botao.addEventListener('click', () => entrada.click());
    zona.addEventListener('dragover', (evento) => {
      evento.preventDefault();
      zona.classList.add('cartao-arquivo__zona--sobre');
    });
    zona.addEventListener('dragleave', () => zona.classList.remove('cartao-arquivo__zona--sobre'));
    zona.addEventListener('drop', (evento) => {
      evento.preventDefault();
      zona.classList.remove('cartao-arquivo__zona--sobre');
      if (!entrada.disabled) {
        somar([...evento.dataTransfer.files]);
      }
    });
    new MutationObserver(mostrarEstado).observe(cartao, { childList: true, subtree: true });
    mostrarEstado();
  };

  const comecar = () => document.querySelectorAll('[data-cartao-arquivo]').forEach(preparar);
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', comecar);
  } else {
    comecar();
  }
})();
