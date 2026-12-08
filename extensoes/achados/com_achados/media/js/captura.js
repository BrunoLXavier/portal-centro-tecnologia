/**
 * Relatar achado (telas 12 e 13, RF-ACH-01). Captura a parte visível da tela com o html2canvas local, com senhas e
 * [data-captura="ocultar"] cobertos já na cópia que ele desenha (RN-ACH-05); a pessoa marca com mouse ou dedo,
 * detalha e envia só a imagem composta, com as marcações e a tarja por cima de tudo. A original não sai daqui.
 * Configuração em Joomla.getOptions('achados'), posta pelo plg_system_achados.
 */
(() => {
  const cfg = window.Joomla && Joomla.getOptions ? Joomla.getOptions('achados') : null;
  if (!cfg) {
    return;
  }
  const T = (chave) => Joomla.Text._(`PLG_SYSTEM_ACHADOS_${chave}`);
  const CORES = { erro: '#b3261e', atencao: '#b45309', sugestao: '#2b3fa6', tarja: '#000000' };
  const TIPOS = ['erro', 'atencao', 'sugestao', 'tarja'];
  const estado = { base: null, marcas: [], tipo: 'erro', desenho: null, ocupado: false };

  const el = (tag, atributos = {}, filhos = []) => {
    const no = document.createElement(tag);
    Object.entries(atributos).forEach(([nome, valor]) => {
      if (nome === 'texto') {
        no.textContent = valor;
      } else {
        no.setAttribute(nome, valor);
      }
    });
    filhos.forEach((filho) => no.append(filho));
    return no;
  };
  const numeradas = () => estado.marcas.filter((m) => m.tipo !== 'tarja');

  /* ---------- Botão e atalho ---------- */

  function botao() {
    const rotulo = cfg.novas > 0 ? `${T('RELATAR')} (${cfg.novas})` : T('RELATAR');
    const lugar = document.querySelector('[data-achados-lugar]');
    const b = el('button', { type: 'button', class: lugar ? 'achados-botao' : 'achados-botao achados-botao--flutuante',
      'data-achados-botao': '', texto: rotulo });
    // Dica ao passar o mouse e descrição para o leitor de tela, com a tecla de atalho (achado 73).
    const dica = cfg.atalho ? `${T('DICA')} ${T('ATALHO').replace('%s', cfg.atalho)}` : T('DICA');
    b.title = dica;
    b.setAttribute('aria-description', dica);
    b.setAttribute('aria-keyshortcuts', String(cfg.atalho || '').replace(/Ctrl/g, 'Control'));
    if (cfg.novas > 0) {
      b.setAttribute('aria-label', `${T('RELATAR')}, ${cfg.novas} ${T('RESPOSTAS_NOVAS')}`);
    }
    b.addEventListener('click', iniciar);
    (lugar || document.body).append(b);
  }

  function atalhoConfere(evento) {
    const partes = String(cfg.atalho || '').split('+').map((p) => p.trim().toLowerCase());
    const tecla = partes.pop();
    return tecla !== undefined && evento.key.toLowerCase() === tecla
      && evento.ctrlKey === partes.includes('ctrl') && evento.altKey === partes.includes('alt')
      && evento.shiftKey === partes.includes('shift');
  }

  /* ---------- Captura ---------- */

  async function capturar() {
    return window.html2canvas(document.body, {
      x: window.scrollX,
      y: window.scrollY,
      width: window.innerWidth,
      height: window.innerHeight,
      windowWidth: window.innerWidth,
      windowHeight: window.innerHeight,
      // Sem zerar a rolagem da cópia, o html2canvas recorta x/y a partir do topo e a captura sai com o topo da
      // página, não com o que está à vista (achado 8).
      scrollX: 0,
      scrollY: 0,
      logging: false,
      ignoreElements: (no) => no.id === 'achados-dialogo' || no.hasAttribute?.('data-achados-botao'),
      onclone: (copia) => {
        copia.querySelectorAll('input[type="password"], [data-captura="ocultar"]').forEach((campo) => {
          Object.assign(campo.style, { background: '#000', color: '#000', borderColor: '#000', textShadow: 'none' });
          if ('value' in campo) {
            campo.value = '';
          }
          campo.querySelectorAll('*').forEach((filho) => { filho.style.visibility = 'hidden'; });
        });
        corrigirParaACaptura(copia);
      },
    });
  }

  // O html2canvas 1.4.1 erra dois desenhos comuns no site, e a captura saía diferente da tela (achados 125, 126 e
  // 130): pinta a sombra interna como fundo cheio e perde o texto solto do item escolhido numa seleção com busca.
  // Os ajustes valem só na cópia que ele desenha; a página não muda.
  function corrigirParaACaptura(copia) {
    const janela = copia.defaultView;
    copia.body.querySelectorAll('*').forEach((no) => {
      const sombra = janela.getComputedStyle(no).boxShadow;
      if (!sombra.includes('inset')) {
        return;
      }
      const faixa = /(rgba?\([^)]*\)|#\w+)\s+(-?[\d.]+)px\s+0px/.exec(sombra);
      no.style.boxShadow = 'none';
      const largura = faixa ? Number(faixa[2]) : 0;
      if (largura !== 0) {
        no.style[largura > 0 ? 'borderLeft' : 'borderRight'] = Math.abs(largura) + 'px solid ' + faixa[1];
      }
    });
    copia.querySelectorAll('.choices__list--single .choices__item').forEach((item) => {
      Object.assign(item.style, { display: 'inline-flex', alignItems: 'center', gap: '4px', width: 'auto' });
    });
  }

  async function iniciar() {
    if (estado.ocupado || !window.html2canvas) {
      return;
    }
    estado.ocupado = true;
    try {
      // A captura vem antes da janela: menus abertos continuam na imagem.
      estado.base = await capturar();
      estado.marcas = [];
      abrirDialogo();
    } catch (erro) {
      estado.ocupado = false;
      Joomla.renderMessages({ error: [T('FALHA_CAPTURA')] });
    }
  }

  /* ---------- Janela, passo 1: marcar ---------- */

  function abrirDialogo() {
    const dialogo = el('dialog', { id: 'achados-dialogo', class: 'achados-dialogo', 'aria-labelledby': 'achados-titulo' });
    dialogo.addEventListener('close', () => { dialogo.remove(); estado.ocupado = false; });
    document.body.append(dialogo);
    passo1(dialogo);
    dialogo.showModal();
  }

  function cabecalho(dialogo, passo) {
    const fechar = el('button', { type: 'button', class: 'btn btn-link achados-fechar', texto: T('FECHAR') });
    fechar.addEventListener('click', () => dialogo.close());
    return el('div', { class: 'achados-cabecalho' }, [
      el('h2', { id: 'achados-titulo', texto: T('RELATAR') }), fechar,
      el('p', { class: 'achados-passo', texto: passo }),
    ]);
  }

  function passo1(dialogo) {
    dialogo.replaceChildren(cabecalho(dialogo, T('PASSO1')));
    const palco = el('div', { class: 'achados-palco' });
    const fundo = estado.base;
    fundo.classList.add('achados-fundo');
    const camada = el('canvas', { class: 'achados-camada', 'aria-label': T('AREA_MARCACAO'), role: 'img' });
    camada.width = fundo.width;
    camada.height = fundo.height;
    palco.append(fundo, camada);
    const ferramentas = el('div', { class: 'achados-ferramentas', role: 'toolbar', 'aria-label': T('FERRAMENTAS') });
    const continuar = el('button', { type: 'button', class: 'btn btn-primary w-100 mt-2' });
    const atualizar = () => {
      desenhar(camada.getContext('2d'), camada, true);
      continuar.textContent = T('CONTINUAR').replace('%d', numeradas().length);
      ferramentas.querySelectorAll('[data-tipo]').forEach((b) => {
        b.setAttribute('aria-pressed', String(b.dataset.tipo === estado.tipo));
        b.disabled = b.dataset.tipo !== 'tarja' && numeradas().length >= cfg.limite;
      });
    };
    TIPOS.forEach((tipo) => {
      const b = el('button', { type: 'button', class: `btn btn-sm achados-tipo achados-tipo--${tipo}`, 'data-tipo': tipo,
        texto: cfg.tipos[tipo] });
      b.addEventListener('click', () => { estado.tipo = tipo; atualizar(); });
      ferramentas.append(b);
    });
    const desfazer = el('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary', texto: T('DESFAZER') });
    desfazer.addEventListener('click', () => { estado.marcas.pop(); atualizar(); });
    ferramentas.append(desfazer);
    continuar.addEventListener('click', () => passo2(dialogo));
    marcarComPonteiro(camada, atualizar);
    dialogo.append(palco, ferramentas, el('p', { class: 'small', texto: T('DICA_MARCAR') }), continuar);
    atualizar();
  }

  function marcarComPonteiro(camada, atualizar) {
    const ponto = (evento) => {
      const r = camada.getBoundingClientRect();
      return { x: Math.min(1, Math.max(0, (evento.clientX - r.left) / r.width)),
        y: Math.min(1, Math.max(0, (evento.clientY - r.top) / r.height)) };
    };
    camada.addEventListener('pointerdown', (evento) => {
      if (estado.tipo !== 'tarja' && numeradas().length >= cfg.limite) {
        return;
      }
      camada.setPointerCapture(evento.pointerId);
      const p = ponto(evento);
      estado.desenho = { tipo: estado.tipo, x0: p.x, y0: p.y, x1: p.x, y1: p.y };
    });
    camada.addEventListener('pointermove', (evento) => {
      if (estado.desenho) {
        Object.assign(estado.desenho, { x1: ponto(evento).x, y1: ponto(evento).y });
        desenhar(camada.getContext('2d'), camada, true);
      }
    });
    camada.addEventListener('pointerup', () => {
      const d = estado.desenho;
      estado.desenho = null;
      if (d && Math.abs(d.x1 - d.x0) > 0.01 && Math.abs(d.y1 - d.y0) > 0.01) {
        estado.marcas.push({ tipo: d.tipo, x: Math.min(d.x0, d.x1), y: Math.min(d.y0, d.y1),
          largura: Math.abs(d.x1 - d.x0), altura: Math.abs(d.y1 - d.y0), comentario: '' });
      }
      atualizar();
    });
  }

  /** Desenha as marcações; a tarja vem por último, por cima de tudo (RN-ACH-02). */
  function desenhar(ctx, canvas, limpar) {
    if (limpar) {
      ctx.clearRect(0, 0, canvas.width, canvas.height);
    }
    const escala = Math.max(1, canvas.width / 600);
    const marcas = estado.desenho ? [...estado.marcas, { ...estado.desenho,
      x: Math.min(estado.desenho.x0, estado.desenho.x1), y: Math.min(estado.desenho.y0, estado.desenho.y1),
      largura: Math.abs(estado.desenho.x1 - estado.desenho.x0), altura: Math.abs(estado.desenho.y1 - estado.desenho.y0) }]
      : estado.marcas;
    let numero = 0;
    const comNumero = marcas.map((m) => ({ ...m, numero: m.tipo === 'tarja' ? 0 : ++numero }));
    [...comNumero.filter((m) => m.tipo !== 'tarja'), ...comNumero.filter((m) => m.tipo === 'tarja')].forEach((m) => {
      const [x, y, w, h] = [m.x * canvas.width, m.y * canvas.height, m.largura * canvas.width, m.altura * canvas.height];
      if (m.tipo === 'tarja') {
        ctx.fillStyle = CORES.tarja;
        ctx.fillRect(x, y, w, h);
        return;
      }
      ctx.lineWidth = 3 * escala;
      ctx.strokeStyle = CORES[m.tipo];
      ctx.strokeRect(x, y, w, h);
      ctx.fillStyle = CORES[m.tipo];
      ctx.fillRect(x, y - 22 * escala, 22 * escala, 22 * escala);
      ctx.fillStyle = '#fff';
      ctx.font = `${14 * escala}px sans-serif`;
      ctx.fillText(String(m.numero), x + 6 * escala, y - 6 * escala);
    });
  }

  /* ---------- Passo 2: detalhar ---------- */

  function passo2(dialogo) {
    dialogo.replaceChildren(cabecalho(dialogo, T('PASSO2')));
    const lista = el('div', { class: 'achados-lista' });
    let numero = 0;
    estado.marcas.forEach((m) => {
      if (m.tipo === 'tarja') {
        lista.append(el('p', { class: 'small', texto: `■ ${cfg.tipos.tarja}: ${T('TARJA_COBRE')}` }));
        return;
      }
      numero += 1;
      const id = `achados-comentario-${numero}`;
      const campo = el('textarea', { id, class: 'form-control', rows: '2', required: '', placeholder: T('COMENTARIO_DICA') });
      campo.value = m.comentario;
      campo.addEventListener('input', () => { m.comentario = campo.value; });
      lista.append(el('div', { class: 'mb-2' }, [
        el('label', { for: id, class: 'form-label', texto: `${numero}. ${cfg.tipos[m.tipo]}` }), campo]));
    });
    const descricao = el('textarea', { id: 'achados-descricao', class: 'form-control', rows: '3',
      placeholder: T('DESCRICAO_DICA') });
    descricao.value = estado.descricao || '';
    descricao.addEventListener('input', () => { estado.descricao = descricao.value; });
    const rotuloDescricao = numeradas().length > 0 ? T('DESCRICAO_OPCIONAL') : T('DESCRICAO');
    const erro = el('div', { class: 'achados-erro', role: 'alert' });
    const voltar = el('button', { type: 'button', class: 'btn btn-outline-primary', texto: T('VOLTAR') });
    voltar.addEventListener('click', () => passo1(dialogo));
    const enviar = el('button', { type: 'button', class: 'btn btn-primary', texto: T('ENVIAR') });
    enviar.addEventListener('click', () => enviarAchado(dialogo, enviar, erro));
    dialogo.append(
      el('h3', { class: 'h6', texto: T('MARCACOES') }), lista,
      el('label', { for: 'achados-descricao', class: 'form-label', texto: rotuloDescricao }), descricao,
      vaiJunto(), erro, el('div', { class: 'achados-acoes' }, [voltar, enviar]),
    );
  }

  function tecnicos() {
    const ua = navigator.userAgent;
    const navegador = (/Edg\//.test(ua) && 'Edge') || (/Firefox\//.test(ua) && 'Firefox')
      || (/Chrome\//.test(ua) && 'Chrome') || (/Safari\//.test(ua) && 'Safari') || 'Outro';
    const sistema = (/Android/.test(ua) && 'Android') || (/iPhone|iPad/.test(ua) && 'iOS')
      || (/Windows/.test(ua) && 'Windows') || (/Mac OS/.test(ua) && 'macOS') || (/Linux/.test(ua) && 'Linux') || '';
    return {
      navegador: [navegador, sistema].filter(Boolean).join(` ${T('NO')} `),
      tela: `${window.screen.width} × ${window.screen.height}`,
      erros: (window.__achadosErros || []).slice(-20).map((e) => String(e).slice(0, 400)),
    };
  }

  /** Antes de enviar, a pessoa vê tudo o que vai junto (RN-ACH-04). */
  function vaiJunto() {
    const t = tecnicos();
    const linhas = [
      [T('TEC_TELA'), document.title || location.pathname],
      [T('TEC_VERSAO'), cfg.versao],
      [T('TEC_PERFIL'), cfg.perfis.join(', ')],
      [T('TEC_NAVEGADOR'), `${t.navegador}, ${t.tela}`],
      [T('TEC_ERROS'), t.erros.length ? t.erros.join(' | ') : T('NENHUM')],
    ];
    return el('details', { class: 'achados-tecnicos' }, [
      el('summary', { texto: T('VAI_JUNTO') }),
      el('dl', {}, linhas.flatMap(([rotulo, valor]) => [el('dt', { texto: rotulo }), el('dd', { texto: valor })])),
    ]);
  }

  /* ---------- Envio ---------- */

  function composta() {
    const final = el('canvas');
    final.width = estado.base.width;
    final.height = estado.base.height;
    const ctx = final.getContext('2d');
    ctx.drawImage(estado.base, 0, 0);
    desenhar(ctx, final, false);
    return final.toDataURL('image/jpeg', 0.85);
  }

  async function enviarAchado(dialogo, botaoEnviar, erro) {
    const faltaComentario = numeradas().some((m) => m.comentario.trim() === '');
    if (faltaComentario || (numeradas().length === 0 && !(estado.descricao || '').trim())) {
      erro.textContent = faltaComentario ? T('ERRO_COMENTARIO') : T('ERRO_DESCRICAO');
      return;
    }
    botaoEnviar.disabled = true;
    let numero = 0;
    const corpo = {
      endereco: location.href,
      titulo: document.title,
      descricao: estado.descricao || '',
      marcacoes: estado.marcas.map((m) => ({ ...m, numero: m.tipo === 'tarja' ? 0 : ++numero })),
      tecnicos: tecnicos(),
      captura: composta(),
    };
    try {
      const resposta = await fetch(cfg.endpoint, { method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(corpo) });
      const dados = await resposta.json();
      if (!dados.ok) {
        throw new Error(dados.erro || T('FALHA_ENVIO'));
      }
      estado.descricao = '';
      dialogo.close();
      // A confirmação aparece depois de a janela fechar (6.9).
      Joomla.renderMessages({ message: [T('ENVIADO')] });
    } catch (falha) {
      erro.textContent = falha.message || T('FALHA_ENVIO');
      botaoEnviar.disabled = false;
    }
  }

  document.addEventListener('keydown', (evento) => {
    if (atalhoConfere(evento)) {
      evento.preventDefault();
      iniciar();
    }
  });
  botao();
})();
