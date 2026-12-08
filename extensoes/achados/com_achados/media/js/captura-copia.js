/**
 * Ajustes da cópia que o html2canvas 1.4.1 desenha, para a captura sair igual à tela. Nada muda na página.
 * - Sombra interna: ele a pinta como fundo cheio (achados 126 e 130); vira borda do mesmo lado.
 * - Item escolhido de uma seleção com busca de escolha única: ele perde o texto solto (achado 125).
 * - Elemento grudado (sticky), como a barra e o índice do formulário: a cópia não tem rolagem e ele ficava no topo
 *   da página, fora do recorte.
 * - Detalhes fechados: ele desenha o conteúdo escondido por cima do que vem depois.
 */
(() => {
  'use strict';

  const MARCA = 'data-achados-grudado';

  /** Antes da captura: guarda onde cada elemento grudado está na página, contando a rolagem. */
  function marcar() {
    document.body.querySelectorAll('*').forEach((no) => {
      if (getComputedStyle(no).position === 'sticky') {
        no.setAttribute(MARCA, String(no.getBoundingClientRect().top + window.scrollY));
      }
    });
  }

  function desmarcar() {
    document.querySelectorAll('[' + MARCA + ']').forEach((no) => no.removeAttribute(MARCA));
  }

  function trocarSombra(no, sombra) {
    const partes = /(rgba?\([^)]*\)|#\w+)\s+(-?[\d.]+)px\s+(-?[\d.]+)px/.exec(sombra);
    no.style.boxShadow = 'none';
    if (!partes) {
      return;
    }
    const [, cor, x, y] = partes;
    const lados = [[Number(x), 'Left', 'Right'], [Number(y), 'Top', 'Bottom']];
    lados.forEach(([deslocamento, positivo, negativo]) => {
      if (deslocamento !== 0) {
        no.style['border' + (deslocamento > 0 ? positivo : negativo)] = Math.abs(deslocamento) + 'px solid ' + cor;
      }
    });
  }

  /** No onclone: ajusta a cópia. */
  function corrigir(copia) {
    const janela = copia.defaultView;
    copia.querySelectorAll('details:not([open]) > :not(summary)').forEach((no) => { no.style.display = 'none'; });
    copia.body.querySelectorAll('*').forEach((no) => {
      const sombra = janela.getComputedStyle(no).boxShadow;
      if (sombra.includes('inset')) {
        trocarSombra(no, sombra);
      }
    });
    copia.querySelectorAll('.choices__list--single .choices__item').forEach((item) => {
      Object.assign(item.style, { display: 'inline-flex', alignItems: 'center', gap: '4px', width: 'auto' });
    });
    copia.querySelectorAll('[' + MARCA + ']').forEach((no) => {
      const naTela = Number(no.getAttribute(MARCA));
      const naCopia = no.getBoundingClientRect().top + janela.scrollY;
      Object.assign(no.style, { position: 'relative', top: (naTela - naCopia) + 'px' });
    });
  }

  window.AchadosCopia = { marcar, desmarcar, corrigir };
})();
