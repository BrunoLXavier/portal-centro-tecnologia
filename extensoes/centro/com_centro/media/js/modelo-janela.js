/**
 * A janela do "Preencher no site" (RN-156): um campo por marcador, preenchido pela origem no formulário, que gera o
 * PDF no servidor. O modelo-site.js a abre pela faixa do campo e cuida do PDF no campo; o servidor confere tudo de
 * novo.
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


  const cabecalho = (janela, nome) => {
    const topo = criar('div', 'centro-modelo-janela__topo');
    const titulo = criar('h2', '', nome);
    titulo.id = 'centro-modelo-titulo';
    const fechar = criar('button', 'btn btn-link', texto('FECHAR'));
    fechar.type = 'button';
    fechar.addEventListener('click', () => janela.close());
    topo.append(titulo, fechar);
    return topo;
  };

  const obrigatoriosVazios = (corpo) => Object.fromEntries([...corpo.querySelectorAll('[required]')]
    .filter((el) => el.value.trim() === '')
    .map((el) => [el.name.slice('valores['.length, -1), texto('OBRIGATORIO')]));

  // O "Gerar PDF": confere os obrigatórios aqui, manda ao servidor e mostra o que ele recusar.
  const aoEnviar = (faixa, janela, corpo, aoGerar) => {
    const { aviso, gerar } = rodape(janela, corpo);
    corpo.addEventListener('submit', async (evento) => {
      evento.preventDefault();
      const vazios = obrigatoriosVazios(corpo);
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
  };

  // Abre a janela do modelo da faixa; ao gerar, entrega o resultado e os valores a aoGerar.
  const abrir = (faixa, valores, aoGerar) => {
    const janela = criar('dialog', 'centro-modelo-janela');
    janela.setAttribute('aria-labelledby', 'centro-modelo-titulo');
    const corpo = criar('form', 'centro-modelo-janela__corpo');
    corpo.noValidate = true;
    const form = faixa.closest('form');
    JSON.parse(faixa.dataset.marcadores || '[]').forEach((m) => corpo.append(linha(m, form, valores)));
    aoEnviar(faixa, janela, corpo, aoGerar);
    janela.append(cabecalho(janela, faixa.dataset.nome), corpo);
    janela.addEventListener('close', () => {
      janela.remove();
      faixa.querySelector('[data-modelo-preencher], [data-modelo-corrigir]')?.focus();
    });
    document.body.append(janela);
    janela.showModal();
  };

  window.CentroModelos = { opcoes, texto, criar, postar, abrir };
})();
