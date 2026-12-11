/**
 * Minijogo escondido no palco (RN-198, achado 129): só na visita seguinte do dia e sem "reduzir movimento". Tocar
 * nos dois losangos azuis preenchidos da fachada, em qualquer ordem e em até 1,5 s, começa um jogo de repetir a
 * sequência de losangos acesos. A geometria é a da fachada pronta do palco.js (largura 118, inclinação 1/1,4). Não
 * guarda nada e não usa o teclado.
 */
(() => {
  'use strict';

  const LARGURA = 118;
  const M = 1 / 1.4;
  const ACESO = 500;
  const APAGADO = 250;
  const JANELA_DOS_TOQUES = 1500;

  const raiz = document.documentElement;
  const tela = document.querySelector('[data-palco] .palco__tela');
  if (!tela || !raiz.classList.contains('visita-seguinte')
    || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    return;
  }
  const texto = (chave, ...valores) => valores.reduce(
    (t, v, i) => t.replace(`%${i + 1}$d`, v).replace('%d', v),
    window.Joomla && Joomla.Text ? Joomla.Text._(chave) : chave,
  );

  /** Losango (a, b) entre os fios a e a+1 de uma direção e b e b+1 da outra, como no palco.js. */
  const centro = () => ({ x: tela.clientWidth / 2, y: tela.clientHeight / 2 });
  const celula = (x, y) => {
    const c = centro();
    const u = x - c.x - M * (y - c.y);
    const v = x - c.x + M * (y - c.y);
    return { a: Math.floor(u / LARGURA), b: Math.floor(v / LARGURA) };
  };
  const ponto = (u, v) => {
    const c = centro();
    return { x: c.x + (u + v) / 2, y: c.y + (v - u) / (2 * M) };
  };
  const cantos = ({ a, b }) => [[a, b], [a + 1, b], [a + 1, b + 1], [a, b + 1]]
    .map(([u, v]) => ponto(u * LARGURA, v * LARGURA));
  const meio = ({ a, b }) => ponto((a + 0.5) * LARGURA, (b + 0.5) * LARGURA);
  const igual = (p, q) => p.a === q.a && p.b === q.b;
  // Os dois painéis azuis preenchidos da fachada (paineis do palco.js), acima do centro da tela.
  const PAINEIS = [{ a: 0, b: -2 }, { a: 1, b: -1 }];
  const painel = (cel) => PAINEIS.some((p) => igual(p, cel));

  const camada = document.createElement('canvas');
  camada.className = 'palco__jogo';
  camada.setAttribute('aria-hidden', 'true');
  tela.appendChild(camada);
  const aviso = document.createElement('div');
  aviso.className = 'palco__jogo-aviso';
  aviso.setAttribute('role', 'status');
  aviso.hidden = true;
  tela.appendChild(aviso);

  const pintar = (cel, cor) => {
    const escala = window.devicePixelRatio || 1;
    camada.width = Math.round(tela.clientWidth * escala);
    camada.height = Math.round(tela.clientHeight * escala);
    const ctx = camada.getContext('2d');
    ctx.setTransform(escala, 0, 0, escala, 0, 0);
    if (!cel) {
      return;
    }
    ctx.beginPath();
    cantos(cel).forEach((p, i) => (i ? ctx.lineTo(p.x, p.y) : ctx.moveTo(p.x, p.y)));
    ctx.closePath();
    ctx.globalAlpha = 0.85;
    ctx.fillStyle = cor;
    ctx.fill();
  };
  const esperar = (ms) => new Promise((pronto) => { setTimeout(pronto, ms); });

  /** Losangos inteiros na tela e fora da placa do texto. */
  const candidatos = () => {
    const placa = tela.querySelector('.palco__placa')?.getBoundingClientRect();
    const caixa = tela.getBoundingClientRect();
    const lista = [];
    const n = Math.ceil(tela.clientWidth / LARGURA) + 4;
    for (let a = -n; a <= n; a += 1) {
      for (let b = -n; b <= n; b += 1) {
        const cel = { a, b };
        const dentro = cantos(cel)
          .every((p) => p.x >= 0 && p.y >= 0 && p.x <= tela.clientWidth && p.y <= tela.clientHeight);
        const m = meio(cel);
        const naPlaca = placa && m.x + caixa.left >= placa.left - 20 && m.x + caixa.left <= placa.right + 20
          && m.y + caixa.top >= placa.top - 20 && m.y + caixa.top <= placa.bottom + 20;
        if (dentro && !naPlaca) {
          lista.push(cel);
        }
      }
    }
    return lista;
  };

  const jogo = { ligado: false, sequencia: [], posicao: 0, mostrando: false };
  const botao = (rotulo, acao) => {
    const b = document.createElement('button');
    b.type = 'button';
    b.textContent = texto(rotulo);
    b.addEventListener('click', (evento) => { evento.stopPropagation(); acao(); });
    return b;
  };
  const avisar = (frase, ...botoes) => {
    aviso.replaceChildren(Object.assign(document.createElement('span'), { textContent: frase }), ...botoes);
    aviso.hidden = false;
  };
  const parar = () => {
    jogo.ligado = false;
    aviso.hidden = true;
    pintar(null);
  };
  const rodada = async () => {
    const lista = candidatos();
    if (lista.length === 0) {
      parar();
      return;
    }
    jogo.sequencia.push(lista[Math.floor(Math.random() * lista.length)]);
    jogo.posicao = 0;
    jogo.mostrando = true;
    avisar(`${texto('TPL_CENTRO_JOGO_REPITA')} · ${texto('TPL_CENTRO_JOGO_NIVEL', jogo.sequencia.length)}`,
      botao('TPL_CENTRO_JOGO_PARAR', parar));
    await esperar(700);
    for (const cel of jogo.sequencia) {
      if (!jogo.ligado) {
        return;
      }
      pintar(cel, '#f28c28');
      await esperar(ACESO);
      pintar(null);
      await esperar(APAGADO);
    }
    jogo.mostrando = false;
  };
  const comecar = () => {
    jogo.ligado = true;
    jogo.sequencia = [];
    rodada();
  };
  const responder = async (cel) => {
    if (jogo.mostrando) {
      return;
    }
    const certo = igual(cel, jogo.sequencia[jogo.posicao]);
    pintar(cel, certo ? '#5f7cf0' : '#c0392b');
    await esperar(220);
    pintar(null);
    if (!certo) {
      jogo.ligado = false;
      avisar(texto('TPL_CENTRO_JOGO_ERROU', jogo.posicao + 1, jogo.sequencia.length),
        botao('TPL_CENTRO_JOGO_DE_NOVO', comecar), botao('TPL_CENTRO_JOGO_FECHAR', parar));
      return;
    }
    jogo.posicao += 1;
    if (jogo.posicao === jogo.sequencia.length) {
      rodada();
    }
  };

  let toques = [];
  tela.addEventListener('click', (evento) => {
    if (evento.target.closest('a, button, .palco__jogo-aviso')) {
      return;
    }
    const caixa = tela.getBoundingClientRect();
    const cel = celula(evento.clientX - caixa.left, evento.clientY - caixa.top);
    if (jogo.ligado) {
      responder(cel);
      return;
    }
    if (!painel(cel)) {
      toques = [];
      return;
    }
    const agora = Date.now();
    toques = toques.filter((t) => agora - t.quando < JANELA_DOS_TOQUES && !igual(t.cel, cel));
    toques.push({ cel, quando: agora });
    if (PAINEIS.every((p) => toques.some((t) => igual(t.cel, p)))) {
      toques = [];
      comecar();
    }
  });
  window.addEventListener('resize', () => { if (!jogo.ligado) { pintar(null); } });
})();
