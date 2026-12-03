/**
 * Ourela (especificação, 7.4): faixa de 28 px na borda esquerda da coluna de leitura, do topo do primeiro
 * bloco (ou de data-ourela-inicio, o primeiro cartão da página inicial) ao fim do último (ou de data-ourela-fim,
 * os botões de Participe), com arremates.
 * O traço amadurece de esboço a projeto e a operação; o fundo só escurece na metade final; um losango laranja
 * marca cada h2. Refeita quando a coluna muda de tamanho. Nada se move sozinho (RN-84): só o indicador azul
 * acompanha a rolagem, fixo no meio da tela e visível enquanto a faixa está nela.
 */
(() => {
  const LARGURA = 28;
  const PASSO = 30;
  const LARANJA = '#f28c28';
  const SVG = 'http://www.w3.org/2000/svg';

  const limitar = (v) => Math.max(0, Math.min(1, v));
  const suave = (a, b, t) => {
    const x = limitar((t - a) / (b - a));
    return x * x * (3 - 2 * x);
  };
  const rgb = (h) => [1, 3, 5].map((i) => parseInt(h.slice(i, i + 2), 16));
  const misturar = (a, b, t) => {
    const B = rgb(b);
    return `#${rgb(a).map((v, i) => Math.round(v + (B[i] - v) * t).toString(16).padStart(2, '0')).join('')}`;
  };

  /** Blocos com altura: o contêiner de mensagens vazio não conta como início. */
  const blocos = (coluna) => [...coluna.children].filter((e) => !e.classList.contains('ourela') && e.offsetHeight > 0);

  function extremos(coluna) {
    const lista = blocos(coluna);
    if (lista.length === 0) {
      return null;
    }
    const topoDa = (e) => e.getBoundingClientRect().top - coluna.getBoundingClientRect().top;
    const fim = coluna.querySelector('[data-ourela-fim]') || lista[lista.length - 1];
    const primeiro = coluna.querySelector('[data-ourela-inicio]') || lista[0];
    const inicio = topoDa(primeiro);
    const nDiamantes = Math.max(1, Math.floor((topoDa(fim) + fim.offsetHeight - inicio) / PASSO));
    return { inicio, fim: inicio + nDiamantes * PASSO, nDiamantes };
  }

  function fundo({ inicio, fim }) {
    let s = '';
    for (let y = inicio; y < fim; y += 6) {
      const t = (y - inicio) / (fim - inicio);
      const cor = misturar(misturar('#e3e9f1', '#d9e2ee', suave(0.1, 0.4, t)), '#121b29', suave(0.48, 0.82, t));
      s += `<rect x="0" y="${y}" width="${LARGURA}" height="${Math.min(6.5, fim - y)}" fill="${cor}"/>`;
    }
    return s;
  }

  function diamante(i, { inicio, fim }) {
    const y = inicio + i * PASSO;
    const cy = y + PASSO / 2;
    const t = (cy - inicio) / (fim - inicio);
    const meio = LARGURA / 2;
    const d = `M0 ${y} L${meio} ${cy} L0 ${y + PASSO} M${LARGURA} ${y} L${meio} ${cy} L${LARGURA} ${y + PASSO}`;
    const torto = (1 - suave(0, 0.38, t)) * (((i * 7) % 5) - 2) * 0.9;
    const vao = 3 * (1 - suave(0.08, 0.42, t));
    const cor = t < 0.5 ? misturar('#8a96a8', '#2b3fa6', suave(0.12, 0.42, t))
      : misturar('#2b3fa6', '#f2f6fb', suave(0.58, 0.9, t));
    const espessura = 1 + 0.25 * suave(0.12, 0.42, t) + suave(0.58, 0.9, t);
    const sombra = suave(0.6, 0.9, t);
    const ponto = suave(0.22, 0.42, t) * (1 - suave(0.56, 0.74, t));
    const tracejado = vao > 0.08 ? `stroke-dasharray="3 ${vao.toFixed(2)}"` : '';
    let s = '';
    if (sombra > 0.01) {
      s += `<path d="${d}" stroke="#6f7f98" stroke-opacity="${sombra.toFixed(2)}" stroke-width="4" fill="none"`
        + ' transform="translate(1.5 1.5)"/>';
    }
    s += `<path d="${d}" transform="translate(${torto.toFixed(2)} 0)" stroke="${cor}"`
      + ` stroke-width="${espessura.toFixed(2)}" fill="none" ${tracejado}/>`;
    if (ponto > 0.01) {
      s += `<circle cx="${meio}" cy="${cy}" r="2" fill="none" stroke="#2b3fa6" stroke-opacity="${ponto.toFixed(2)}"/>`;
    }
    return s;
  }

  /** Losango laranja alinhado a cada título de seção: tracejado e vazado no topo, sólido no fim. */
  function marcadores(coluna, { inicio, fim }) {
    const topoDaColuna = coluna.getBoundingClientRect().top;
    return [...coluna.querySelectorAll('h2')].map((h) => {
      const r = h.getBoundingClientRect();
      const y = r.top - topoDaColuna + r.height / 2;
      if (y < inicio || y > fim) {
        return '';
      }
      const t = limitar((y - inicio) / (fim - inicio));
      const vao = 2 * (1 - suave(0.08, 0.42, t));
      const tracejado = vao > 0.08 ? `stroke-dasharray="2 ${vao.toFixed(2)}"` : '';
      const d = `M${LARGURA / 2} ${y - 13} L${LARGURA - 2} ${y} L${LARGURA / 2} ${y + 13} L2 ${y} Z`;
      return `<path d="${d}" fill="${LARANJA}" fill-opacity="${suave(0.3, 0.8, t).toFixed(2)}" stroke="${LARANJA}"`
        + ` stroke-width="1.6" ${tracejado}/><line x1="${LARGURA}" y1="${y}" x2="${LARGURA + 10}" y2="${y}"`
        + ` stroke="${LARANJA}" stroke-width="${(1 + suave(0.3, 0.8, t)).toFixed(1)}"/>`;
    }).join('');
  }

  function desenhar(coluna, svg) {
    const faixa = extremos(coluna);
    if (faixa === null) {
      svg.innerHTML = '';
      return null;
    }
    let linhas = '';
    for (let i = 0; i < faixa.nDiamantes; i += 1) {
      linhas += diamante(i, faixa);
    }
    const arremate = (y, cor) => `<rect x="0" y="${y - 1.5}" width="${LARGURA}" height="3" fill="${cor}"/>`;
    svg.setAttribute('height', String(coluna.offsetHeight));
    svg.innerHTML = fundo(faixa)
      + `<line x1="${LARGURA + 0.5}" y1="${faixa.inicio}" x2="${LARGURA + 0.5}" y2="${faixa.fim}" stroke="#c3cddb"/>`
      + linhas + marcadores(coluna, faixa) + arremate(faixa.inicio, '#8a96a8') + arremate(faixa.fim, '#f2f6fb');
    return faixa;
  }

  function criarIndicador() {
    const svg = document.createElementNS(SVG, 'svg');
    svg.setAttribute('class', 'ourela__indicador');
    svg.setAttribute('viewBox', '0 0 28 24');
    svg.setAttribute('aria-hidden', 'true');
    svg.innerHTML = '<path d="M14 1 L24 12 L14 23 L4 12 Z" fill="#2b3fa6" stroke="#fff" stroke-width="1.5"/>';
    document.body.appendChild(svg);
    return svg;
  }

  function iniciar(coluna) {
    const svg = document.createElementNS(SVG, 'svg');
    svg.setAttribute('class', 'ourela');
    svg.setAttribute('width', String(LARGURA + 12));
    svg.setAttribute('aria-hidden', 'true');
    coluna.prepend(svg);
    const indicador = criarIndicador();
    let faixa = null;

    const posicionar = () => {
      const topo = coluna.getBoundingClientRect().top;
      const meio = window.innerHeight / 2 - topo;
      const visivel = faixa !== null && meio > faixa.inicio + 4 && meio < faixa.fim - 4;
      indicador.classList.toggle('visivel', visivel);
      indicador.style.left = `${coluna.getBoundingClientRect().left}px`;
    };
    const refazer = () => {
      faixa = desenhar(coluna, svg);
      posicionar();
    };

    new ResizeObserver(refazer).observe(coluna);
    window.addEventListener('resize', refazer);
    window.addEventListener('scroll', posicionar, { passive: true });
    if (document.fonts) {
      document.fonts.ready.then(refazer);
    }
    refazer();
  }

  document.querySelectorAll('[data-ourela]').forEach(iniciar);
})();
