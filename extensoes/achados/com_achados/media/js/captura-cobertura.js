/**
 * Dados pessoais cobertos na captura (RN-ACH-05, PEN-004). Roda no onclone, sobre a cópia que o html2canvas desenha:
 * a página não muda e a imagem nunca existe sem a cobertura. Cada campo coberto vira uma faixa cinza com o texto
 * "dado pessoal", diferente da tarja preta desenhada à mão.
 * A regra pega o que tem cara de dado pessoal em qualquer tela (senha, e-mail, telefone, links de e-mail e de
 * telefone, autocomplete de nome, e-mail ou telefone); o que nenhuma regra reconhece, como um nome numa célula de
 * tabela, leva data-captura="ocultar" no leiaute.
 */
(() => {
  'use strict';

  const SELETOR = [
    'input[type="password"]', 'input[type="email"]', 'input[type="tel"]',
    'a[href^="mailto:"]', 'a[href^="tel:"]',
    '[autocomplete~="name"]', '[autocomplete~="given-name"]', '[autocomplete~="family-name"]',
    '[autocomplete~="email"]', '[autocomplete~="tel"]', '[autocomplete~="username"]',
    '[data-captura="ocultar"]',
  ].join(', ');
  const CONTROLES = ['INPUT', 'SELECT', 'TEXTAREA', 'BUTTON', 'IMG', 'SVG', 'CANVAS', 'VIDEO'];

  /** A faixa: em linha, do tamanho do que cobre; em bloco, da largura do conteúdo de quem a recebe. */
  function faixa(copia, texto, medida) {
    const no = copia.createElement('span');
    no.textContent = texto;
    Object.assign(no.style, {
      display: medida.emLinha ? 'inline-flex' : 'flex', alignItems: 'center', justifyContent: 'center',
      boxSizing: 'border-box', width: medida.emLinha ? medida.largura + 'px' : '100%', maxWidth: '100%',
      height: medida.altura + 'px', padding: '0 6px', overflow: 'hidden', whiteSpace: 'nowrap',
      verticalAlign: 'middle', background: '#5b6675', color: '#fff', border: '0', borderRadius: '0',
      font: '600 10px/1 system-ui, sans-serif', letterSpacing: '.06em', textTransform: 'uppercase',
      textShadow: 'none', boxShadow: 'none',
    });
    return no;
  }

  function cobrirUm(no, janela, texto) {
    const caixa = no.getBoundingClientRect();
    const estilo = janela.getComputedStyle(no);
    if (no.type === 'hidden' || estilo.display === 'none' || caixa.width === 0) {
      return;
    }
    const copia = no.ownerDocument;
    const largura = Math.max(40, Math.round(caixa.width));
    const altura = Math.max(14, Math.round(caixa.height));
    if (CONTROLES.includes(no.tagName.toUpperCase()) || no.tagName === 'A') {
      // O próprio campo sai da cópia: o valor digitado não chega ao html2canvas.
      const emLinha = estilo.display.startsWith('inline');
      no.replaceWith(faixa(copia, texto, { emLinha, largura, altura }));
      return;
    }
    const emLinha = estilo.display === 'inline';
    const conteudo = no.clientHeight - parseFloat(estilo.paddingTop) - parseFloat(estilo.paddingBottom);
    no.replaceChildren(faixa(copia, texto, { emLinha, largura, altura: emLinha ? altura : Math.max(14, conteudo) }));
  }

  /** Troca cada campo coberto pela faixa. Um erro aqui derruba a captura inteira, de propósito. */
  function cobrir(copia, texto) {
    const janela = copia.defaultView;
    const achados = Array.from(copia.body.querySelectorAll(SELETOR));
    // Dentro de um coberto, o de fora já resolve; cobrir o de dentro depois mexeria num nó que saiu da cópia.
    achados.filter((no) => !achados.some((outro) => outro !== no && outro.contains(no)))
      .forEach((no) => cobrirUm(no, janela, texto));
  }

  window.AchadosCobertura = { cobrir, SELETOR };
})();
