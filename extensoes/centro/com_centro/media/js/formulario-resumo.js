/**
 * Resumo antes de enviar (RN-133): no formulário com data-resumo, o botão de envio vira "Revisar pedido". Passadas a
 * conferência do Joomla e a do navegador (o Joomla só confere os campos com a classe required), a página troca o
 * formulário pelo resumo, bloco a bloco, só com o que foi preenchido;
 * "Enviar" aperta o botão de antes, e o servidor confere tudo de novo (RN-120). Sem JavaScript, o botão envia direto.
 */
(() => {
  'use strict';

  const { texto, titulos, porBloco, marcar } = window.CentroFormulario;
  const ESCOLHA = ['radio', 'checkbox'];
  const SOBRA = 'input, select, textarea, button, small, .form-text, .escolha__definicao, .sala__ficha,'
    + ' .escolha__ocupada, .star, .bloco-titulo__numero';

  const limpo = (no) => {
    if (!no) {
      return '';
    }
    const copia = no.cloneNode(true);
    copia.querySelectorAll(SOBRA).forEach((e) => e.remove());
    return copia.textContent.replace(/\s+/g, ' ').replace(/\s*\*\s*$/, '').trim();
  };

  const rotuloDoCampo = (form, campo) => (campo.id
    ? form.querySelector('label[for="' + CSS.escape(campo.id) + '"]') : null) || campo.closest('label');

  // A pergunta de uma escolha é a legenda do seu grupo; caixa sozinha (como "Li os prazos") vira pergunta e "Sim".
  const legendaDe = (campo) => {
    const grupo = ESCOLHA.includes(campo.type) ? campo.closest('fieldset:not([data-caminho])') : null;
    return grupo ? grupo.querySelector(':scope > legend') : null;
  };

  const pergunta = (form, campo) => {
    const legenda = legendaDe(campo);
    let rotulo = legenda ? limpo(legenda) : '';
    if (!rotulo && campo.type === 'hidden') {
      rotulo = limpo(campo.closest('.control-group')?.querySelector('label'));
    }
    rotulo = rotulo || limpo(rotuloDoCampo(form, campo)) || campo.name;
    const visitante = campo.closest('[data-visitante]');
    if (!visitante) {
      return rotulo;
    }
    const numero = [...form.querySelectorAll('[data-visitante]')].indexOf(visitante) + 1;
    return limpo(visitante.querySelector('legend')) + ' ' + numero + ' · ' + rotulo;
  };

  const resposta = (form, campo) => {
    if (ESCOLHA.includes(campo.type)) {
      return legendaDe(campo) ? limpo(rotuloDoCampo(form, campo)) : texto('COM_CENTRO_SITE_RESUMO_SIM', 'Sim');
    }
    if (campo.type === 'file') {
      return [...campo.files].map((f) => f.name).join(', ');
    }
    if (campo.tagName === 'SELECT') {
      return [...campo.selectedOptions].filter((o) => o.value !== '').map((o) => o.textContent.trim()).join(', ');
    }
    if (campo.type === 'date') {
      return campo.value.split('-').reverse().join('/');
    }
    return campo.type === 'hidden' ? limpo(campo.closest('li')) : campo.value.trim();
  };

  const respostas = (form, lista) => {
    const porNome = new Map();
    lista.filter((c) => !ESCOLHA.includes(c.type) || c.checked).forEach((campo) => {
      const valor = resposta(form, campo);
      if (valor === '') {
        return;
      }
      if (!porNome.has(campo.name)) {
        porNome.set(campo.name, { pergunta: pergunta(form, campo), valores: [] });
      }
      porNome.get(campo.name).valores.push(valor);
    });
    return [...porNome.values()];
  };

  const marcarErro = (campo, errado) => {
    campo.classList.toggle('is-invalid', errado);
    if (errado) {
      campo.setAttribute('aria-invalid', 'true');
    } else if (!campo.classList.contains('invalid')) {
      campo.removeAttribute('aria-invalid');
    }
  };

  // Devolve o primeiro campo errado, ou null. Campos fora da tela não contam, salvo os do Solicitante resumido.
  const conferir = (form) => {
    const doJoomla = !document.formvalidator || document.formvalidator.isValid(form);
    const errados = [...form.elements].filter((c) => c.willValidate
      && (c.getClientRects().length > 0 || c.closest('[data-solicitante-campos]')))
      .filter((c) => {
        const errado = !c.checkValidity();
        marcarErro(c, errado);
        return errado;
      });
    return errados[0] || (doJoomla ? null : form.querySelector('[aria-invalid="true"]'));
  };

  const mostrarErro = (form, campo) => {
    const solicitante = campo.closest('[data-solicitante-campos][hidden]');
    if (solicitante) {
      form.querySelector('[data-corrigir-solicitante]')?.click();
    }
    if (typeof campo.reportValidity === 'function' && !campo.checkValidity()) {
      campo.reportValidity();
    } else {
      campo.scrollIntoView({ block: 'center' });
    }
  };

  const elemento = (tag, classe, conteudo) => {
    const e = document.createElement(tag);
    if (classe) {
      e.className = classe;
    }
    e.textContent = conteudo || '';
    return e;
  };

  const iniciar = (form) => {
    // O botão principal leva a classe validate; outros (como "Enviar mesmo assim", do conflito de sala) também passam
    // pelo resumo, e "Enviar" aperta o que a pessoa escolheu.
    const botao = form.querySelector('button[type="submit"].validate') || form.querySelector('button[type="submit"]');
    if (!botao) {
      return;
    }
    marcar(form);
    const enviar = botao.textContent.trim();
    botao.textContent = texto('COM_CENTRO_SITE_RESUMO_REVISAR', 'Revisar pedido');
    const secao = elemento('section', 'resumo-do-pedido');
    secao.hidden = true;
    let confirmado = false;
    let escolhido = botao;
    const formulario = () => form.closest('.indice-forma') || form;

    const voltar = (destino) => {
      secao.hidden = true;
      formulario().hidden = false;
      (destino || botao).scrollIntoView({ block: destino ? 'start' : 'center' });
    };

    const bloco = (titulo, itens) => {
      const caixa = elemento('div', 'resumo-do-pedido__bloco');
      const cabeca = elemento('h3', 'resumo-do-pedido__cabeca', limpo(titulo));
      const corrigir = elemento('button', 'btn btn-link', texto('COM_CENTRO_SITE_RESUMO_CORRIGIR', 'Corrigir'));
      corrigir.type = 'button';
      corrigir.setAttribute('aria-label', corrigir.textContent + ': ' + titulo.dataset.nome);
      corrigir.addEventListener('click', () => voltar(titulo));
      cabeca.append(corrigir);
      const lista = elemento('dl');
      itens.forEach((item) => lista.append(elemento('dt', '', item.pergunta),
        elemento('dd', '', item.valores.join(', '))));
      caixa.append(cabeca, lista);
      return caixa;
    };

    const montar = () => {
      const h1 = document.querySelector('main h1');
      const titulo = elemento('h2', 'resumo-do-pedido__titulo', texto('COM_CENTRO_SITE_RESUMO_TITULO',
        'Confira o seu pedido'));
      titulo.tabIndex = -1;
      const blocos = titulos(form);
      const grupos = porBloco(form, blocos);
      const caixas = blocos.map((t, i) => [t, respostas(form, grupos[i])]).filter(([, itens]) => itens.length > 0)
        .map(([t, itens]) => bloco(t, itens));
      const acoes = elemento('div', 'd-flex gap-2');
      const mandar = elemento('button', 'btn btn-laranja flex-fill', enviar);
      const desistir = elemento('button', 'btn btn-outline-primary', texto('COM_CENTRO_SITE_RESUMO_VOLTAR',
        'Voltar ao formulário'));
      mandar.type = 'button';
      desistir.type = 'button';
      mandar.addEventListener('click', () => {
        confirmado = true;
        mandar.disabled = true;
        escolhido.click();
      });
      desistir.addEventListener('click', () => voltar(null));
      acoes.append(mandar, desistir);
      const aviso = elemento('p', 'resumo-do-pedido__ainda', (h1 ? h1.textContent.trim() + ' · ' : '')
        + texto('COM_CENTRO_SITE_RESUMO_AINDA', 'ainda não enviado'));
      secao.replaceChildren(titulo, aviso, ...caixas, acoes);
      return titulo;
    };

    const corrigido = (evento) => {
      const campo = evento.target;
      if (campo.name && campo.checkValidity()) {
        form.querySelectorAll('[name="' + CSS.escape(campo.name) + '"].is-invalid')
          .forEach((c) => marcarErro(c, false));
      }
    };
    form.addEventListener('input', corrigido);
    form.addEventListener('change', corrigido);

    const revisar = (evento) => {
      if (confirmado) {
        return;
      }
      evento.preventDefault();
      escolhido = evento.currentTarget;
      const errado = conferir(form);
      if (errado) {
        mostrarErro(form, errado);
        return;
      }
      if (!secao.isConnected) {
        formulario().before(secao);
      }
      const titulo = montar();
      formulario().hidden = true;
      secao.hidden = false;
      titulo.scrollIntoView({ block: 'start' });
      titulo.focus({ preventScroll: true });
    };
    form.querySelectorAll('button[type="submit"]').forEach((b) => b.addEventListener('click', revisar));
  };

  const comecar = () => document.querySelectorAll('form[data-resumo]').forEach(iniciar);
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', comecar);
  } else {
    comecar();
  }
})();
