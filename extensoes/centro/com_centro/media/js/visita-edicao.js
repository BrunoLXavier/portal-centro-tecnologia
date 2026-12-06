/**
 * Editar visita (RN-167). Contábil: cada dado mostra a escolha da lista ou, quando o pedido trouxe texto digitado, o
 * texto, com o link para trocar; ao trocar, o outro se esvazia, para só um valer. Abas: a aba que tem campo marcado
 * como inválido pela conferência do Joomla mostra quantos. O tipo de solicitação é obrigatório na visita. Sem este
 * script, os dois campos aparecem.
 */
(() => {
  const form = document.querySelector('[data-visita-edicao]');
  if (!form) {
    return;
  }

  form.querySelectorAll('[data-contabil]').forEach((par) => {
    const [escolha, texto] = par.querySelectorAll(':scope > .control-group');
    const select = escolha?.querySelector('select');
    const entrada = texto?.querySelector('input');
    if (!select || !entrada) {
      return;
    }
    const link = document.createElement('button');
    link.type = 'button';
    link.className = 'btn btn-link btn-sm centro-contabil__trocar';
    const mostrar = (digitado) => {
      escolha.hidden = digitado;
      texto.hidden = !digitado;
      (digitado ? texto : escolha).querySelector('.controls')?.append(link);
      link.textContent = digitado ? form.dataset.textoEscolher : form.dataset.textoDigitar;
    };
    link.addEventListener('click', () => {
      const digitado = texto.hidden;
      if (digitado) {
        select.value = '';
      } else {
        entrada.value = '';
      }
      mostrar(digitado);
      (digitado ? entrada : select).focus();
    });
    mostrar(entrada.value.trim() !== '');
  });

  // RN-167: o tipo de solicitação é obrigatório só na visita; no evento o campo some e deixa de ser conferido.
  const natureza = form.querySelector('[name="jform[natureza]"]');
  const tipo = form.querySelector('[name="jform[tipo_solicitacao_id]"]');
  if (natureza && tipo) {
    const exigir = () => {
      const visita = natureza.value === 'visita';
      tipo.required = visita;
      tipo.classList.toggle('required', visita);
      if (!visita) {
        tipo.classList.remove('invalid');
      }
    };
    natureza.addEventListener('change', exigir);
    exigir();
  }

  // A contagem de campos a corrigir em cada aba, refeita quando a conferência marca ou desmarca um campo.
  const contar = () => {
    form.querySelectorAll('joomla-tab-element').forEach((painel) => {
      const botao = form.querySelector(`[aria-controls="${painel.id}"]`);
      if (!botao) {
        return;
      }
      const erros = painel.querySelectorAll('input.invalid, select.invalid, textarea.invalid').length;
      let marca = botao.querySelector('.centro-aba__erros');
      if (erros === 0) {
        marca?.remove();
        return;
      }
      if (!marca) {
        marca = document.createElement('span');
        marca.className = 'centro-aba__erros';
        botao.append(marca);
      }
      marca.textContent = String(erros);
      marca.title = `${erros} ${form.dataset.textoErros}`;
    });
  };
  new MutationObserver(contar).observe(form, { subtree: true, attributes: true, attributeFilter: ['class'] });
})();
