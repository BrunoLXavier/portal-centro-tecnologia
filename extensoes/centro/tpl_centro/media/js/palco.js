/**
 * Palco (especificação, 7.2): a rolagem dos primeiros ~600 px tece a fachada, da fibra (p de 0 a 0,33)
 * à trama (0,33 a 0,66) e à fachada (0,66 a 1). Três azuis do SENAI para cada laranja do SESI, nas duas direções.
 * Redesenha só em requestAnimationFrame disparado pela rolagem e só com o palco na tela; nunca segura a rolagem
 * (RN-84). Visita seguinte do dia ou "reduzir movimento": fachada pronta, sem animar (RN-80, RN-81).
 */
(() => {
  const PERCURSO = 600;
  const AZUIS = ['#2b3fa6', '#3d5bd9', '#5f7cf0'];
  const LARANJA = '#f28c28';
  const CLARO = '#f2f6fb';

  const limitar = (v) => Math.max(0, Math.min(1, v));
  const lerp = (a, b, t) => a + (b - a) * t;
  const rgb = (h) => [1, 3, 5].map((i) => parseInt(h.slice(i, i + 2), 16));
  const misturar = (a, b, t) => {
    const B = rgb(b);
    return `rgb(${rgb(a).map((v, i) => Math.round(v + (B[i] - v) * t)).join(',')})`;
  };
  const corDoFio = (k) => {
    const r = ((k % 4) + 4) % 4;
    return r === 3 ? LARANJA : AZUIS[r];
  };

  /** Medidas da trama em cada fase. */
  function fases(p) {
    const t1 = limitar(p / 0.33);
    const t2 = limitar((p - 0.33) / 0.33);
    const t3 = limitar((p - 0.66) / 0.34);
    const largura = t3 > 0 ? lerp(56, 118, t3) : lerp(84, 56, t2);
    const fio = t3 > 0 ? lerp(6.5, 9, t3) : (t1 < 1 ? lerp(1.6, 3, t1) : lerp(3, 6.5, t2));
    return { t1, t2, t3, largura, altura: largura * 1.4, inclinacao: 1 / 1.4, fio };
  }

  function traco(ctx, cor, alfa, espessura) {
    ctx.strokeStyle = cor;
    ctx.globalAlpha = alfa;
    ctx.lineWidth = espessura;
    ctx.stroke();
  }

  /** Fios: tracejados e tortos na fibra, contínuos na trama, claros como aletas na fachada. */
  function fios(ctx, f, tela) {
    const { t1, t3, largura, inclinacao: m, fio } = f;
    const cx = tela.largura / 2;
    const cy = tela.altura / 2;
    const n = Math.ceil((tela.largura + tela.altura * m) / largura) + 1;
    ctx.setLineDash(t1 < 1 ? [5 + 190 * t1, 16 * (1 - t1)] : []);
    for (const s of [1, -1]) {
      for (let k = -n; k <= n; k += 1) {
        const c = cx + k * largura - s * m * cy;
        const x0 = c - s * m * 30;
        const x1 = c + s * m * (tela.altura + 30);
        if (Math.max(x0, x1) < -30 || Math.min(x0, x1) > tela.largura + 30) {
          continue;
        }
        const base = corDoFio(k * s + (s < 0 ? 1 : 0));
        const giro = ((1 - t1) * (((k * 37 + (s > 0 ? 0 : 5)) % 11) - 5) * 1.8 * Math.PI) / 180;
        ctx.save();
        ctx.translate(cx, cy);
        ctx.rotate(giro);
        ctx.translate(-cx, -cy);
        ctx.beginPath();
        ctx.moveTo(x0, -30);
        ctx.lineTo(x1, tela.altura + 30);
        traco(ctx, base, 0.12 + 0.1 * t3, fio * 3);
        traco(ctx, misturar(base, CLARO, t3 * 0.85), 0.55 + 0.45 * t1, fio);
        if (t3 > 0) {
          ctx.setLineDash([]);
          traco(ctx, base, 0.25 + 0.75 * t3, 1.6);
        }
        ctx.restore();
      }
    }
    ctx.setLineDash([]);
  }

  /** Cruzamentos por cima e por baixo, que fecham a trama. */
  function cruzamentos(ctx, f, tela) {
    const { t1, t2, t3, largura, inclinacao: m, fio } = f;
    if (t1 < 1 || t2 <= 0) {
      return;
    }
    const cx = tela.largura / 2;
    const cy = tela.altura / 2;
    const n = Math.ceil((tela.largura + tela.altura * m) / largura) + 1;
    const ux = m / Math.hypot(m, 1);
    const uy = 1 / Math.hypot(m, 1);
    const meio = fio * 1.5;
    for (let k = -n; k <= n; k += 1) {
      for (let j = -n; j <= n; j += 1) {
        const y = ((j - k) * largura) / (2 * m) + cy;
        const x = cx + k * largura - m * cy + m * y;
        if (((k + j) % 2 + 2) % 2 || y < -10 || y > tela.altura + 10 || x < -10 || x > tela.largura + 10) {
          continue;
        }
        ctx.beginPath();
        ctx.moveTo(x - ux * meio, y - uy * meio);
        ctx.lineTo(x + ux * meio, y + uy * meio);
        traco(ctx, '#01040b', 0.5 * t2, fio + 3);
        traco(ctx, misturar(corDoFio(k), CLARO, t3 * 0.85), t2, fio);
      }
    }
  }

  /** Os dois painéis em losango da fachada, em dois azuis, como na fachada real do prédio (achado 80). */
  function paineis(ctx, f, tela) {
    const { t3, largura, altura } = f;
    if (t3 <= 0) {
      return;
    }
    const y = tela.altura / 2 - altura;
    [[-1, AZUIS[0]], [0, AZUIS[1]]].forEach(([k, cor]) => {
      const x = tela.largura / 2 + k * largura + largura / 2;
      ctx.beginPath();
      ctx.moveTo(x - largura / 2, y);
      ctx.lineTo(x, y - altura / 2);
      ctx.lineTo(x + largura / 2, y);
      ctx.lineTo(x, y + altura / 2);
      ctx.closePath();
      ctx.fillStyle = cor;
      ctx.globalAlpha = 0.9 * t3;
      ctx.fill();
    });
  }

  function desenhar(canvas, p) {
    const escala = window.devicePixelRatio || 1;
    const tela = { largura: canvas.clientWidth, altura: canvas.clientHeight };
    if (canvas.width !== Math.round(tela.largura * escala) || canvas.height !== Math.round(tela.altura * escala)) {
      canvas.width = Math.round(tela.largura * escala);
      canvas.height = Math.round(tela.altura * escala);
    }
    const ctx = canvas.getContext('2d');
    const f = fases(p);
    ctx.setTransform(escala, 0, 0, escala, 0, 0);
    ctx.globalAlpha = 1;
    ctx.fillStyle = misturar('#050b18', '#0a1430', f.t3);
    ctx.fillRect(0, 0, tela.largura, tela.altura);
    paineis(ctx, f, tela);
    fios(ctx, f, tela);
    cruzamentos(ctx, f, tela);
    ctx.globalAlpha = 1;
  }

  function iniciarPalco(elemento, opcoes) {
    const canvas = elemento.querySelector('canvas');
    const anima = opcoes.primeiraVisitaDoDia && !opcoes.reduzirMovimento;
    const progresso = () => (anima ? limitar(window.scrollY / PERCURSO) : 1);
    let ultimo = -1;
    let naTela = true;
    let pedido = 0;

    const quadro = () => {
      pedido = 0;
      const p = progresso();
      if (Math.abs(p - ultimo) > 0.002 || (p === 1 && ultimo !== 1)) {
        desenhar(canvas, p);
        ultimo = p;
      }
    };
    const pedir = () => {
      if (naTela && pedido === 0) {
        pedido = window.requestAnimationFrame(quadro);
      }
    };

    new IntersectionObserver(([registro]) => {
      naTela = registro.isIntersecting;
      pedir();
    }).observe(elemento);
    if (anima) {
      window.addEventListener('scroll', pedir, { passive: true });
    }
    window.addEventListener('resize', () => {
      ultimo = -1;
      pedir();
    });
    pedir();
  }

  const palco = document.querySelector('[data-palco]');
  if (palco) {
    iniciarPalco(palco, {
      primeiraVisitaDoDia: document.documentElement.classList.contains('primeira-visita'),
      reduzirMovimento: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
    });
  }
})();
