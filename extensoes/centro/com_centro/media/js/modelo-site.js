/**
 * Preencher no site (RN-156): a janela com um campo por marcador, preenchida pela origem no formulário, que gera o
 * PDF no servidor e o mostra no campo de arquivo. Sem assinatura, o PDF vai no envio por um oculto
 * jform[gerados][<campo>][]; com assinatura, só fica para baixar e assinar. O servidor confere tudo de novo.
 */
(() => {
  'use strict';

  const opcoes = (window.Joomla && Joomla.getOptions && Joomla.getOptions('com_centro.modelos')) || {};
  const texto = (chave) => (window.Joomla && Joomla.Text ? Joomla.Text._('COM_CENTRO_MODELO_JS_' + chave, '') : '');
  const criar = (tag, classe, conteudo) => {
    const el = document.createElement(tag);
    if (classe) {
      el.className = classe;
    }
    if (conteudo !== undefined) {
      el.textContent = conteudo;
    }
    return el;
  };
  const hora = () => new Date().toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
  // Os valores da vez anterior, por campo, para o Refazer.
  const anteriores = new Map();

  // O valor que o formulário tem agora para "solicitante.<campo>" ou "formulario.<campo>", como a pessoa o vê.
  const daOrigem = (form, origem) => {
    const campo = (origem || '').split('.').slice(1).join('.');
    if (!form || campo === '') {
      return '';
    }
    // Na visita e no evento, o nome de quem pede é o campo "demandante" (BlocoSolicitante).
    const nomes = ['jform[' + campo + ']', 'jform[caminho][' + campo + ']'];
    if (origem === 'solicitante.nome') {
      nomes.push('jform[demandante]');
    }
    const achados = [...form.elements].filter((el) => nomes.includes(el.name) && !el.matches(':disabled'));
    const el = achados.find((e) => e.type !== 'radio' || e.checked);
    if (!el || (el.type === 'checkbox' && !el.checked)) {
      return '';
    }
    if (el.tagName === 'SELECT') {
      return el.selectedIndex > 0 || el.value !== '' ? el.options[el.selectedIndex].text.trim() : '';
    }
    if (el.type === 'radio' || el.type === 'checkbox') {
      const rotulo = el.closest('label') || (el.id ? form.querySelector('label[for="' + el.id + '"]') : null);
      return rotulo ? rotulo.textContent.trim() : el.value;
    }
    return el.value.trim();
  };

  const entrada = (marcador) => {
    const tipo = marcador.tipo;
    const el = criar(tipo === 'texto_longo' ? 'textarea' : 'input', 'form-control');
    if (tipo === 'texto_longo') {
      el.rows = 4;
      el.maxLength = 4000;
    } else {
      el.type = { data: 'date', email: 'email' }[tipo] || 'text';
      el.maxLength = 255;
    }
    if (tipo === 'telefone' || tipo === 'reais') {
      el.dataset.formato = tipo === 'reais' ? 'valor' : 'telefone';
    }
    if (tipo === 'numero' || tipo === 'reais' || tipo === 'cpf') {
      el.inputMode = tipo === 'cpf' ? 'numeric' : 'decimal';
    }
    el.name = 'valores[' + marcador.chave + ']';
    el.required = marcador.obrigatorio;
    return el;
  };

  // A data do formulário pode vir em dd/mm/aaaa; o campo de data só aceita aaaa-mm-dd.
  const paraOCampo = (marcador, valor) => {
    const br = marcador.tipo === 'data' ? valor.match(/^(\d{2})\/(\d{2})\/(\d{4})/) : null;
    return br ? br[3] + '-' + br[2] + '-' + br[1] : valor;
  };

  const linha = (marcador, form, valores) => {
    const caixa = criar('div', 'centro-modelo-janela__campo');
    const id = 'centro-modelo-' + marcador.chave;
    const rotulo = criar('label', 'form-label', marcador.nome || marcador.chave);
    rotulo.htmlFor = id;
    const el = entrada(marcador);
    el.id = id;
    const daVez = valores ? valores[marcador.chave] : undefined;
    const veio = daVez === undefined && marcador.origem ? daOrigem(form, marcador.origem) : '';
    el.value = paraOCampo(marcador, daVez !== undefined ? daVez : veio);
    if (marcador.obrigatorio) {
      rotulo.append(criar('span', 'centro-modelo-janela__obrigatorio', ' *'));
    }
    if (veio !== '') {
      const doSolicitante = marcador.origem.startsWith('solicitante.');
      rotulo.append(criar('span', 'centro-modelo-janela__veio', texto(doSolicitante ? 'DO_SOLICITANTE'
        : 'DO_FORMULARIO')));
    }
    if (marcador.sensivel) {
      rotulo.append(criar('span', 'centro-modelo-janela__sensivel', texto('SENSIVEL')));
    }
    caixa.append(rotulo, el);
    const ajuda = [marcador.ajuda, marcador.sensivel ? texto('SENSIVEL_AJUDA') : ''].filter(Boolean).join(' ');
    if (ajuda) {
      const p = criar('div', 'form-text', ajuda);
      p.id = id + '-ajuda';
      el.setAttribute('aria-describedby', p.id);
      caixa.append(p);
    }
    caixa.append(criar('div', 'centro-modelo-janela__erro'));
    return caixa;
  };

  const mostrarErros = (janela, erros) => {
    janela.querySelectorAll('.centro-modelo-janela__campo').forEach((caixa) => {
      const el = caixa.querySelector('input, textarea');
      const chave = el.name.slice('valores['.length, -1);
      const mensagem = erros[chave] || '';
      caixa.querySelector('.centro-modelo-janela__erro').textContent = mensagem;
      el.classList.toggle('is-invalid', mensagem !== '');
      el.toggleAttribute('aria-invalid', mensagem !== '');
    });
    const primeiro = janela.querySelector('.is-invalid');
    if (primeiro) {
      primeiro.focus();
    }
  };

  const valoresDaJanela = (corpo) => Object.fromEntries([...new FormData(corpo).entries()]
    .filter(([nome]) => nome.startsWith('valores['))
    .map(([nome, valor]) => [nome.slice('valores['.length, -1), String(valor)]));

  // Gerar no formulário manda o modelo; Corrigir (RN-158) manda o documento que será a versão anterior.
  const postar = async (tarefa, campos) => {
    const dados = new FormData();
    Object.entries(campos).forEach(([nome, valor]) => dados.append(nome, valor));
    dados.append(opcoes.token, '1');
    const resposta = await fetch(opcoes.base + tarefa, { method: 'POST', body: dados, credentials: 'same-origin' });
    return { situacao: resposta.status, corpo: await resposta.json().catch(() => ({})) };
  };

  const enviar = (faixa, valores) => {
    const campos = Object.fromEntries(Object.entries(valores).map(([chave, valor]) => ['valores[' + chave + ']',
      valor]));
    return faixa.dataset.documento ? postar('corrigir', { documento: faixa.dataset.documento, ...campos })
      : postar('gerar', { modelo: faixa.dataset.modelo, ...campos });
  };

  const rodape = (janela, corpo) => {
    const pe = criar('div', 'centro-modelo-janela__rodape');
    const aviso = criar('p', 'centro-modelo-janela__aviso');
    aviso.setAttribute('role', 'alert');
    const cancelar = criar('button', 'btn btn-outline-primary', texto('CANCELAR'));
    cancelar.type = 'button';
    cancelar.addEventListener('click', () => janela.close());
    const gerar = criar('button', 'btn btn-primary', texto('GERAR'));
    gerar.type = 'submit';
    pe.append(aviso, cancelar, gerar);
    corpo.append(pe);
    return { aviso, gerar };
  };

  // Abre a janela do modelo da faixa; ao gerar, entrega o resultado e os valores a aoGerar.
  const abrir = (faixa, valores, aoGerar) => {
    const marcadores = JSON.parse(faixa.dataset.marcadores || '[]');
    const janela = criar('dialog', 'centro-modelo-janela');
    janela.setAttribute('aria-labelledby', 'centro-modelo-titulo');
    const topo = criar('div', 'centro-modelo-janela__topo');
    const titulo = criar('h2', '', faixa.dataset.nome);
    titulo.id = 'centro-modelo-titulo';
    const fechar = criar('button', 'btn btn-link', texto('FECHAR'));
    fechar.type = 'button';
    fechar.addEventListener('click', () => janela.close());
    topo.append(titulo, fechar);
    const corpo = criar('form', 'centro-modelo-janela__corpo');
    corpo.noValidate = true;
    const form = faixa.closest('form');
    marcadores.forEach((m) => corpo.append(linha(m, form, valores)));
    const { aviso, gerar } = rodape(janela, corpo);
    corpo.addEventListener('submit', async (evento) => {
      evento.preventDefault();
      const vazios = Object.fromEntries([...corpo.querySelectorAll('[required]')]
        .filter((el) => el.value.trim() === '').map((el) => [el.name.slice('valores['.length, -1),
          texto('OBRIGATORIO')]));
      if (Object.keys(vazios).length > 0) {
        mostrarErros(janela, vazios);
        aviso.textContent = texto('REVISE');
        return;
      }
      const daVez = valoresDaJanela(corpo);
      gerar.disabled = true;
      aviso.textContent = texto('GERANDO');
      try {
        const { situacao, corpo: resposta } = await enviar(faixa, daVez);
        if (situacao === 200 && resposta.id) {
          janela.close();
          aoGerar(resposta, daVez);
          return;
        }
        if (resposta.erros) {
          mostrarErros(janela, resposta.erros);
        }
        aviso.textContent = resposta.erros ? texto('REVISE') : resposta.mensagem || texto('FALHOU');
      } catch (erro) {
        aviso.textContent = texto('FALHOU');
      } finally {
        gerar.disabled = false;
      }
    });
    janela.append(topo, corpo);
    janela.addEventListener('close', () => {
      janela.remove();
      faixa.querySelector('[data-modelo-preencher], [data-modelo-corrigir]')?.focus();
    });
    document.body.append(janela);
    janela.showModal();
  };

  // O campo de arquivo da faixa: o gerado sem assinatura conta como o arquivo, então o campo deixa de ser exigido.
  const exigirArquivo = (faixa, exigir) => {
    const arquivo = faixa.parentElement.querySelector('input[type="file"]');
    if (!arquivo || (!exigir && !arquivo.required) || (exigir && arquivo.dataset.eraObrigatorio !== '1')) {
      return;
    }
    arquivo.dataset.eraObrigatorio = '1';
    arquivo.required = exigir;
    arquivo.classList.toggle('required', exigir);
  };

  const acao = (rotulo, aoClicar, href) => {
    const el = criar(href ? 'a' : 'button', href ? '' : 'btn btn-link', rotulo);
    if (href) {
      el.href = href;
      el.target = '_blank';
      el.rel = 'noopener';
    } else {
      el.type = 'button';
      el.addEventListener('click', aoClicar);
    }
    return el;
  };

  const mostrarGerado = (faixa, resposta) => {
    const lugar = faixa.querySelector('.centro-modelo__gerado');
    const campo = faixa.dataset.campo;
    const assinatura = Boolean(resposta.assinatura);
    const ver = opcoes.base.replace('format=raw&', '') + 'ver&id=' + resposta.id;
    const caixa = criar('div', 'centro-gerado' + (assinatura ? ' centro-gerado--assinar' : ''));
    const nome = criar('div', 'centro-gerado__nome', faixa.dataset.nome + '.pdf');
    const detalhe = assinatura ? texto('ASSINAR_AVISO').replace('%s', hora())
      : texto('GERADO_AS').replace('%s', hora()) + ' · ' + texto(resposta.paginas === 1 ? 'PAGINA' : 'PAGINAS')
        .replace('%d', resposta.paginas);
    nome.append(criar('small', '', detalhe));
    const refazer = acao(texto('REFAZER'), () => abrir(faixa, anteriores.get(faixa), (r, v) => gerado(faixa, r, v)));
    caixa.append(criar('span', 'centro-gerado__pdf', 'PDF'), nome, acao(texto(assinatura ? 'ASSINAR' : 'VER'),
      null, ver), refazer);
    lugar.replaceChildren(caixa);
    if (assinatura) {
      const passos = criar('ol', 'centro-gerado__passos');
      passos.append(criar('li', 'centro-gerado__feito', texto('PASSO_1')), criar('li', '', texto('PASSO_2')),
        criar('li', '', texto('PASSO_3')));
      lugar.append(passos);
      return;
    }
    const oculto = criar('input');
    oculto.type = 'hidden';
    oculto.name = 'jform[gerados][' + campo + '][]';
    oculto.value = String(resposta.id);
    caixa.append(acao(texto('TIRAR'), () => {
      lugar.replaceChildren();
      exigirArquivo(faixa, true);
      faixa.querySelector('[data-modelo-preencher]')?.focus();
    }), oculto);
    exigirArquivo(faixa, false);
  };

  const gerado = (faixa, resposta, valores) => {
    anteriores.set(faixa, valores);
    mostrarGerado(faixa, resposta);
  };

  // O PDF que estava no envio recusado volta ao campo (o servidor só o devolve se ainda for desta sessão).
  const comecar = () => document.querySelectorAll('.centro-modelo[data-gerado]').forEach((faixa) => {
    mostrarGerado(faixa, JSON.parse(faixa.dataset.gerado));
  });
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', comecar);
  } else {
    comecar();
  }

  // RN-158: a versão nova entra no pedido, e a página mostra a lista atualizada; com assinatura, só baixa.
  const corrigir = async (faixa) => {
    const { situacao, corpo } = await postar('anteriores', { documento: faixa.dataset.documento });
    if (situacao !== 200) {
      faixa.querySelector('.centro-modelo__gerado').textContent = corpo.mensagem || texto('FALHOU');
      return;
    }
    abrir(faixa, corpo.valores, (resposta) => {
      if (resposta.assinatura) {
        mostrarGerado(faixa, resposta);
      } else {
        window.location.reload();
      }
    });
  };

  document.addEventListener('click', (evento) => {
    const botao = evento.target.closest('[data-modelo-preencher], [data-modelo-corrigir]');
    const faixa = botao ? botao.closest('.centro-modelo') : null;
    if (faixa && botao.hasAttribute('data-modelo-corrigir')) {
      corrigir(faixa);
    } else if (faixa) {
      abrir(faixa, anteriores.get(faixa), (resposta, valores) => gerado(faixa, resposta, valores));
    }
  });
})();
