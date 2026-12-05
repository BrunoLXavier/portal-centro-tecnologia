/**
 * Formulários do site: blocos numerados e índice (RN-132). Os blocos são os títulos h2 (e legend.h2) do formulário
 * marcado com data-indice, na ordem da página; os campos de cada bloco são os que vêm depois do título e antes do
 * próximo. Sem JavaScript, nada muda.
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

    const titulos = () => [...form.querySelectorAll('h2, legend.h2')].filter((t) => !t.closest('[hidden]'));
    form.querySelectorAll('h2, legend.h2').forEach((t, i) => {
      t.dataset.nome = t.textContent.trim();
      t.id = t.id || 'bloco-' + (i + 1);
      t.classList.add('bloco-titulo');
      t.insertAdjacentHTML('afterbegin', '<span class="bloco-titulo__ordem"></span>');
      t.insertAdjacentHTML('beforeend', ' <small class="bloco-titulo__numero"></small>');
    });

    const doBloco = (blocos, no) => {
      for (let i = blocos.length - 1; i >= 0; i -= 1) {
        if (blocos[i].compareDocumentPosition(no) & Node.DOCUMENT_POSITION_FOLLOWING) {
          return i;
        }
      }
      return -1;
    };

    const campos = () => [...form.elements].filter((c) => c.name && !c.disabled
      && !['hidden', 'submit', 'button'].includes(c.type) && !c.closest('[aria-hidden="true"]'));

    // Completo só depois de a pessoa mexer no bloco ou passar dele: valores que já vêm marcados não contam sozinhos.
    const situacoes = (blocos, agora) => {
      const todos = campos();
      const porBloco = blocos.map(() => []);
      todos.forEach((c) => {
        const i = doBloco(blocos, c);
        if (i >= 0) {
          porBloco[i].push(c);
        }
      });
      const doServidor = new Set([...form.querySelectorAll('.invalid-feedback.d-block')]
        .map((e) => doBloco(blocos, e)).filter((i) => i >= 0 && !mexidos.has(i)));
      return porBloco.map((lista, i) => {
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
      const blocos = titulos();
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
        passo.firstElementChild.innerHTML = t ? '<b>' + de(agora + 1, blocos.length) + '</b> · ' + escapar(t.dataset.nome)
          : '';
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
      mexidos.add(doBloco(titulos(), evento.target));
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

  const comecar = () => document.querySelectorAll('form[data-indice]').forEach(iniciar);
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', comecar);
  } else {
    comecar();
  }
})();
