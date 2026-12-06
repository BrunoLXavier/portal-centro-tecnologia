/**
 * Tela Centro › Formulários (RN-169): a coluna mostra um painel por vez (Textos da página, E-mails de aviso ou um
 * bloco), com o número de mudanças de cada um, e a busca procura no nome, na ajuda e nos textos de todos os painéis,
 * sem diferenciar acento nem maiúscula. Os painéis ficam todos no mesmo formulário: Salvar grava tudo.
 */
(() => {
  'use strict';

  const tela = document.getElementById('adminForm');
  const busca = tela ? tela.querySelector('[data-busca]') : null;
  if (!busca) {
    return;
  }
  const texto = (chave, ...valores) => valores.reduce(
    (frase, valor) => frase.replace('%s', valor),
    Joomla.Text._(`COM_CENTRO_FORMULARIOS_${chave}`),
  );
  const botoes = [...tela.querySelectorAll('[data-mostrar]')];
  const painelDe = (botao) => document.getElementById(botao.dataset.mostrar);
  const memoria = `centro.formulario.${tela.querySelector('[name="formulario"]').value}`;
  const plano = (frase) => frase.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
  const destaques = window.CSS && CSS.highlights ? CSS.highlights : null;

  // As linhas que a busca vê: os campos e os textos, cada uma com o que se procura nela.
  const linhas = () => [...tela.querySelectorAll('tr[data-campo], tr:has([data-editar-texto])')];
  const onde = (linha) => [...linha.querySelectorAll('[data-nome], [data-como-esta]')];
  const ajudaDe = (linha) => {
    if (!linha.dataset.campo) {
      return '';
    }
    const digitada = linha.querySelector('[data-ajuda]').value;
    return digitada || (JSON.parse(linha.dataset.dados).ajuda ?? '');
  };

  const contar = () => botoes.forEach((botao) => {
    const mudancas = painelDe(botao).querySelectorAll('.table-warning').length;
    const marca = botao.querySelector('[data-mudancas]');
    marca.textContent = String(mudancas);
    marca.title = texto('MUDADOS', mudancas);
    marca.hidden = mudancas === 0;
    const nome = painelDe(botao).querySelector('.card-header [data-nome]');
    if (nome) {
      botao.querySelector('[data-nome-do-painel]').textContent = nome.textContent;
    }
  });

  const mostrar = (botao) => {
    botoes.forEach((outro) => {
      painelDe(outro).hidden = outro !== botao;
      outro.toggleAttribute('aria-current', outro === botao);
    });
    sessionStorage.setItem(memoria, botao.dataset.mostrar);
  };

  // Pinta o termo nos textos achados; o texto das linhas não muda, porque o diálogo o lê.
  const destacar = (termo, nos) => {
    if (!destaques) {
      return;
    }
    const faixas = [];
    nos.forEach((elemento) => {
      const caminho = document.createTreeWalker(elemento, NodeFilter.SHOW_TEXT);
      for (let no = caminho.nextNode(); no; no = caminho.nextNode()) {
        const original = no.textContent;
        const posicoes = [];
        let normal = '';
        [...original].forEach((letra, indice) => {
          const parte = plano(letra);
          normal += parte;
          posicoes.push(...Array(parte.length).fill(indice));
        });
        let achado = normal.indexOf(termo);
        while (achado >= 0) {
          const faixa = new Range();
          faixa.setStart(no, posicoes[achado]);
          faixa.setEnd(no, posicoes[achado + termo.length - 1] + 1);
          faixas.push(faixa);
          achado = normal.indexOf(termo, achado + termo.length);
        }
      }
    });
    destaques.set('centro-busca', new Highlight(...faixas));
  };

  const limparBusca = () => {
    tela.querySelectorAll('[data-busca-escondido]').forEach((elemento) => {
      elemento.hidden = false;
      elemento.removeAttribute('data-busca-escondido');
    });
    tela.querySelectorAll('[data-item]').forEach((item) => { item.draggable = true; });
    tela.querySelectorAll('[data-mover]').forEach((botao) => { botao.disabled = false; });
    botoes.forEach((botao) => {
      botao.querySelector('[data-contagem]').textContent = botao.dataset.contagem;
    });
    destaques?.delete('centro-busca');
  };

  const esconder = (elemento) => {
    if (!elemento.hidden) {
      elemento.hidden = true;
      elemento.setAttribute('data-busca-escondido', '');
    }
  };

  const procurar = () => {
    limparBusca();
    const termo = plano(busca.value.trim());
    const buscando = termo !== '';
    tela.querySelectorAll('[data-sem-busca]').forEach((titulo) => { titulo.hidden = buscando; });
    tela.querySelector('[data-busca-achados]').hidden = !buscando;
    tela.querySelector('[data-busca-limpar]').hidden = !buscando;
    const resumo = tela.querySelector('[data-busca-resumo]');
    resumo.classList.toggle('visually-hidden', !buscando);
    if (!buscando) {
      resumo.textContent = '';
      mostrar(botoes.find((botao) => botao.dataset.mostrar === sessionStorage.getItem(memoria)) ?? botoes[0]);
      return;
    }
    // O arraste fica desligado durante a busca: a ordem só faz sentido com todos à vista.
    tela.querySelectorAll('[data-item]').forEach((item) => { item.draggable = false; });
    tela.querySelectorAll('[data-mover]').forEach((botao) => { botao.disabled = true; });
    // O título da seção (bloco, textos da página ou um e-mail) também conta: achado nele, a seção vem inteira.
    const titulos = [...tela.querySelectorAll('[data-painel] .card-header h2')]
      .filter((titulo) => plano(titulo.textContent).includes(termo));
    const secoesAchadas = new Set(titulos.map((titulo) => titulo.closest('section')));
    const achadas = linhas().filter((linha) => {
      const acha = secoesAchadas.has(linha.closest('section'))
        || plano(onde(linha).map((no) => no.textContent).join(' ') + ' ' + ajudaDe(linha)).includes(termo);
      if (!acha) {
        esconder(linha);
      }
      return acha;
    });
    tela.querySelectorAll('[data-painel] tbody').forEach((grupo) => {
      if (![...grupo.rows].some((linha) => !linha.hidden)) {
        esconder(grupo);
      }
    });
    let partes = 0;
    let total = 0;
    botoes.forEach((botao) => {
      const painel = painelDe(botao);
      // O bloco comum (sem linhas) conta 1 quando o título dele é achado.
      const semLinhas = [...secoesAchadas]
        .filter((secao) => painel.contains(secao) && !secao.querySelector('tr')).length;
      const quantas = achadas.filter((linha) => painel.contains(linha)).length + semLinhas;
      total += quantas;
      painel.hidden = quantas === 0;
      painel.querySelectorAll('section').forEach((secao) => {
        const visivel = secao.querySelector('tr:not([hidden])[data-campo], tr:not([hidden]):has([data-editar-texto])');
        if (!visivel && !secoesAchadas.has(secao)) {
          esconder(secao);
        }
      });
      botao.querySelector('[data-contagem]').textContent = String(quantas);
      if (quantas === 0) {
        esconder(botao.closest('li'));
      } else {
        partes += 1;
      }
    });
    tela.querySelector('[data-busca-achados]').textContent = partes === 1
      ? texto('BUSCA_ACHADOS_1') : texto('BUSCA_ACHADOS', partes);
    const termoDigitado = busca.value.trim();
    if (total === 0) {
      resumo.textContent = texto('BUSCA_NADA', termoDigitado);
    } else {
      resumo.textContent = total === 1
        ? texto('BUSCA_RESUMO_1', termoDigitado) : texto('BUSCA_RESUMO', termoDigitado, total);
    }
    destacar(termo, [...titulos, ...achadas.flatMap(onde)]);
  };

  botoes.forEach((botao) => {
    botao.dataset.contagem = botao.querySelector('[data-contagem]').textContent;
    botao.addEventListener('click', () => {
      if (busca.value.trim() === '') {
        mostrar(botao);
      } else {
        painelDe(botao).scrollIntoView({ block: 'start', behavior: 'smooth' });
      }
    });
  });
  busca.addEventListener('input', procurar);
  busca.addEventListener('keydown', (evento) => {
    if (evento.key === 'Enter') {
      evento.preventDefault();
    }
  });
  tela.querySelector('[data-limpar]').addEventListener('click', () => {
    busca.value = '';
    procurar();
    busca.focus();
  });
  // Os diálogos marcam a linha mudada e o título do bloco: a coluna acompanha quando cada um fecha.
  document.querySelectorAll('dialog').forEach((dialogo) => dialogo.addEventListener('close', () => {
    contar();
    if (busca.value.trim() !== '') {
      procurar();
    }
  }));

  // Depois de um Salvar recusado, abre o primeiro painel com erro.
  const comErro = botoes.find((botao) => painelDe(botao).querySelector('.text-danger'));
  const guardado = botoes.find((botao) => botao.dataset.mostrar === sessionStorage.getItem(memoria));
  mostrar(comErro ?? guardado ?? botoes[0]);
  contar();
})();
