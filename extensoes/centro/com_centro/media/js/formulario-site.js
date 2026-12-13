/**
 * Formulários do site: blocos numerados e índice (RN-132). Os blocos são os títulos h2 (e legend.h2) do formulário,
 * na ordem da página; os campos de cada bloco são os que vêm depois do título e antes do próximo. O formulário com
 * data-indice ganha números e índice; o resumo antes de enviar (formulario-resumo.js) usa os mesmos blocos.
 * Sem JavaScript, nada muda.
 */
(() => {
  'use strict';

  const texto = (chave, padrao) => {
    const valor = window.Joomla && Joomla.Text ? Joomla.Text._(chave, '') : '';
    return valor || padrao;
  };
  const de = (n, total) => texto('COM_CENTRO_SITE_INDICE_DE', '%s de %s').replace('%s', n).replace('%s', total);
  const escapar = (s) => s.replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
  const SINAL = { ok: '✓', ag: '›', err: '!', '': '' };

  const preenchido = (campo) => {
    if (campo.type === 'checkbox' || campo.type === 'radio') {
      return campo.checked;
    }
    return campo.type === 'file' ? campo.files.length > 0 : campo.value.trim() !== '';
  };

  const valido = (campo, campos) => {
    if (campo.type === 'checkbox' && campo.name.endsWith('[]')) {
      return campos.some((c) => c.name === campo.name && c.checked);
    }
    return campo.checkValidity() && (campo.type === 'radio' || preenchido(campo));
  };

  const TITULOS = 'h2, legend.h2';
  const titulos = (form) => [...form.querySelectorAll(TITULOS)].filter((t) => !t.closest('[hidden]'));

  const doBloco = (blocos, no) => {
    for (let i = blocos.length - 1; i >= 0; i -= 1) {
      if (blocos[i].compareDocumentPosition(no) & Node.DOCUMENT_POSITION_FOLLOWING) {
        return i;
      }
    }
    return -1;
  };

  // Campos que vão no envio (:disabled pega também os de um fieldset desligado); dos ocultos, só os das listas
  // montadas na tela (as organizações escolhidas).
  const campos = (form) => [...form.elements].filter((c) => c.name && !c.matches(':disabled')
    && !['submit', 'button'].includes(c.type) && (c.type !== 'hidden' || c.closest('li'))
    && !c.closest('[aria-hidden="true"]'));

  const porBloco = (form, blocos) => {
    const grupos = blocos.map(() => []);
    campos(form).forEach((c) => {
      const i = doBloco(blocos, c);
      if (i >= 0) {
        grupos[i].push(c);
      }
    });
    return grupos;
  };

  const marcar = (form) => form.querySelectorAll(TITULOS).forEach((t, i) => {
    if (!t.dataset.nome) {
      t.dataset.nome = t.textContent.trim();
      t.id = t.id || 'bloco-' + (i + 1);
      t.classList.add('bloco-titulo');
    }
  });

  // PEN-011: a seleção com busca (Choices.js) refaz as opções a partir do <select>; esconder a opção não basta. O
  // filtro feito por script (centros de custo e coordenações, RN-134, RN-137) tira e devolve as opções do <select> e
  // pede à busca que as releia. A lista inteira, na ordem de origem, fica guardada.
  const guardadas = new WeakMap();
  const opcoes = (lista) => {
    if (!guardadas.has(lista)) {
      guardadas.set(lista, [...lista.options]);
    }
    return guardadas.get(lista);
  };
  const buscaDe = (lista) => lista.closest('joomla-field-fancy-select')?.choicesInstance;
  // A busca, ao tirar a escolha de antes, desmarca a opção do <select>: o valor vai por último.
  const escolher = (lista, valor) => {
    const busca = buscaDe(lista);
    if (busca) {
      busca.removeActiveItems();
      busca.setChoiceByValue(valor);
    }
    lista.value = valor;
  };
  const filtrarOpcoes = (lista, mostra) => {
    const valor = lista.value;
    const todas = opcoes(lista);
    const visiveis = todas.filter((opcao) => opcao.value === '' || mostra(opcao));
    todas.filter((opcao) => !visiveis.includes(opcao)).forEach((opcao) => opcao.remove());
    visiveis.forEach((opcao) => lista.appendChild(opcao));
    buscaDe(lista)?.refresh(false, false, true);
    escolher(lista, visiveis.some((opcao) => opcao.value === valor) ? valor : '');
  };

  window.CentroFormulario = { texto, titulos, porBloco, doBloco, marcar, opcoes, filtrarOpcoes, escolher };

  const iniciar = (form) => {
    const nav = document.createElement('nav');
    nav.className = 'indice';
    nav.setAttribute('aria-label', texto('COM_CENTRO_SITE_INDICE', 'Blocos do formulário'));
    nav.innerHTML = '<button type="button" class="indice__passo" aria-expanded="false"><span></span>'
      + '<span class="indice__abrir">' + escapar(texto('COM_CENTRO_SITE_INDICE_ABRIR', 'Blocos')) + ' ▾</span></button>'
      + '<div class="indice__lista"><b class="indice__titulo"></b><ol></ol></div>';
    const h1 = document.querySelector('main h1');
    nav.querySelector('.indice__titulo').textContent = h1 ? h1.textContent.trim() : '';
    const envoltorio = document.createElement('div');
    envoltorio.className = 'indice-forma';
    form.before(envoltorio);
    envoltorio.append(nav, form);

    const passo = nav.querySelector('.indice__passo');
    const lista = nav.querySelector('ol');
    const mexidos = new Set();
    let ultimo = '';

    marcar(form);
    form.querySelectorAll(TITULOS).forEach((t) => {
      t.insertAdjacentHTML('afterbegin', '<span class="bloco-titulo__ordem"></span>');
      t.insertAdjacentHTML('beforeend', ' <small class="bloco-titulo__numero"></small>');
    });

    // Completo só depois de a pessoa mexer no bloco ou passar dele: valores que já vêm marcados não contam sozinhos.
    const situacoes = (blocos, agora) => {
      const grupos = porBloco(form, blocos);
      const todos = grupos.flat();
      const doServidor = new Set([...form.querySelectorAll('.invalid-feedback.d-block')]
        .map((e) => doBloco(blocos, e)).filter((i) => i >= 0 && !mexidos.has(i)));
      return grupos.map((lista, i) => {
        if (doServidor.has(i) || lista.some((c) => c.getAttribute('aria-invalid') === 'true')) {
          return 'err';
        }
        const vistos = mexidos.has(i) || i < agora;
        return vistos && lista.filter((c) => c.required).every((c) => valido(c, todos)) ? 'ok' : '';
      });
    };

    const atual = (blocos) => {
      const linha = window.innerHeight * 0.4;
      let i = 0;
      blocos.forEach((t, j) => {
        if (t.getBoundingClientRect().top < linha) {
          i = j;
        }
      });
      return i;
    };

    const atualizar = () => {
      const blocos = titulos(form);
      const agora = atual(blocos);
      const estados = situacoes(blocos, agora);
      blocos.forEach((t, i) => {
        t.querySelector('.bloco-titulo__ordem').textContent = (i + 1) + '. ';
        t.querySelector('.bloco-titulo__numero').textContent = de(i + 1, blocos.length);
      });
      const itens = blocos.map((t, i) => {
        const estado = estados[i] === 'err' ? 'err' : (i === agora ? 'ag' : estados[i]);
        const leitor = estados[i] === 'err' ? texto('COM_CENTRO_SITE_INDICE_ERRO', 'com erro')
          : (estados[i] === 'ok' ? texto('COM_CENTRO_SITE_INDICE_COMPLETO', 'completo') : '');
        return '<li class="' + estado + '"' + (i === agora ? ' aria-current="step"' : '') + '><a href="#' + t.id
          + '"><i aria-hidden="true">' + SINAL[estado] + '</i>' + (i + 1) + '. ' + escapar(t.dataset.nome)
          + (leitor ? '<span class="visually-hidden"> (' + escapar(leitor) + ')</span>' : '') + '</a></li>';
      }).join('');
      if (itens !== ultimo) {
        ultimo = itens;
        lista.innerHTML = itens;
        const t = blocos[agora];
        passo.firstElementChild.innerHTML = t
          ? '<b>' + de(agora + 1, blocos.length) + '</b> · ' + escapar(t.dataset.nome) : '';
      }
    };

    let pendente = false;
    const agendar = () => {
      if (!pendente) {
        pendente = true;
        requestAnimationFrame(() => {
          pendente = false;
          atualizar();
        });
      }
    };
    const mexeu = (evento) => {
      mexidos.add(doBloco(titulos(form), evento.target));
      agendar();
    };

    form.addEventListener('input', mexeu);
    form.addEventListener('change', mexeu);
    window.addEventListener('scroll', agendar, { passive: true });
    window.addEventListener('resize', agendar);
    new MutationObserver(agendar).observe(form, {
      subtree: true, attributes: true, attributeFilter: ['hidden', 'disabled', 'aria-invalid', 'required'],
    });
    passo.addEventListener('click', () => {
      const aberto = nav.classList.toggle('indice--aberto');
      passo.setAttribute('aria-expanded', aberto ? 'true' : 'false');
    });
    lista.addEventListener('click', () => {
      nav.classList.remove('indice--aberto');
      passo.setAttribute('aria-expanded', 'false');
    });

    atualizar();
    // Erro do servidor: a página abre no primeiro bloco com erro.
    const primeiro = lista.querySelector('li.err a');
    if (primeiro) {
      document.getElementById(primeiro.getAttribute('href').slice(1)).scrollIntoView({ block: 'start' });
    }
  };

  // RN-146: a descrição da opção escolhida aparece abaixo da seleção (Escolha::selecao).
  const descrever = (caixa) => {
    const campo = document.getElementById(caixa.dataset.descricaoDe);
    const descricoes = JSON.parse(caixa.dataset.descricoes || '{}');
    const mostrar = () => {
      const texto = campo ? descricoes[campo.value] || '' : '';
      caixa.textContent = texto;
      caixa.hidden = texto === '';
    };
    if (campo) {
      campo.addEventListener('change', mostrar);
      mostrar();
    }
  };

  // RN-148: a busca (Choices.js) que nasce dentro de um caminho desligado se desliga, e a seleção junto, para sempre;
  // quando o script da página liga e mostra o caminho, as duas voltam. Escondida, a busca fica como está.
  // PEN-011: a busca procura também na descrição da opção (data-label-description, RN-146). O Choices.js do Joomla
  // não tem opção para isso: acrescenta-se a chave à busca interna dele; se ela mudar numa versão nova, a busca volta a
  // procurar só no nome.
  const DESCRICAO = 'labelDescription.trusted';
  const comDescricao = (busca) => {
    const chaves = busca._searcher?._fuseOptions?.keys;
    if (Array.isArray(chaves) && !chaves.includes(DESCRICAO)) {
      chaves.push(DESCRICAO);
      busca._searcher.reset();
    }
  };

  const ligarBuscas = (form) => {
    const ligar = () => form.querySelectorAll('joomla-field-fancy-select').forEach((campo) => {
      const busca = campo.choicesInstance;
      if (busca) {
        comDescricao(busca);
      }
      if (busca && busca.containerOuter.isDisabled && !campo.closest('fieldset:disabled, [hidden]')) {
        busca.enable();
      }
    });
    // Depois dos outros ouvintes da mudança, que ligam e desligam os blocos; a busca pode nascer depois do script.
    form.addEventListener('change', () => setTimeout(ligar));
    form.addEventListener('focusin', ligar);
    if (window.customElements) {
      customElements.whenDefined('joomla-field-fancy-select').then(ligar);
    }
  };

  // RN-179: o texto do "Outro" abre só com "Outro" escolhido num controle ligado (o caminho desligado do pedido
  // administrativo não conta); fechado, fica desligado e não vai no envio. Depois dos ouvintes que ligam os blocos.
  const escolheuOutro = (campo) => !campo.matches(':disabled') && (campo.tagName === 'SELECT'
    ? [...campo.selectedOptions].some((opcao) => opcao.value === 'outro')
    : campo.checked && campo.value === 'outro');
  const ligarOutros = () => {
    const caixas = [...document.querySelectorAll('[data-outro]')];
    const atualizar = () => caixas.forEach((caixa) => {
      const nome = caixa.dataset.outro;
      const raiz = caixa.closest('form') || document;
      const campos = [...raiz.querySelectorAll(`[name="${nome}"], [name="${nome.slice(0, -1)}][]"]`)];
      const aberto = campos.some(escolheuOutro);
      caixa.hidden = !aberto;
      caixa.querySelectorAll('input[name], textarea[name]').forEach((campo) => {
        campo.disabled = !aberto;
        campo.required = aberto;
        campo.classList.toggle('required', aberto);
      });
    });
    if (caixas.length > 0) {
      document.addEventListener('change', () => setTimeout(atualizar));
      atualizar();
    }
  };

  // Achado 131: o validador do Joomla só reconfere o campo ao sair dele, e o calendário preenche a data sem a pessoa
  // passar pelo campo; o aviso "preencha este campo" ficava sobre a data já escolhida. Na captura, antes do índice.
  const reconferir = (form) => form.addEventListener('change', (evento) => {
    if (evento.target.classList?.contains('invalid') && document.formvalidator) {
      document.formvalidator.validate(evento.target);
    }
  }, true);

  const comecar = () => {
    document.querySelectorAll('form[data-indice]').forEach(reconferir);
    document.querySelectorAll('form[data-indice]').forEach(iniciar);
    document.querySelectorAll('form[data-indice]').forEach(ligarBuscas);
    document.querySelectorAll('[data-descricao-de]').forEach(descrever);
    ligarOutros();
  };
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', comecar);
  } else {
    comecar();
  }
})();
