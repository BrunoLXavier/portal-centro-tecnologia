/**
 * O botão Opções da barra (RN-170) abre o painel lateral da tela; Fechar e Cancelar o fecham sem gravar. Depois de um
 * envio recusado, o painel volta aberto, com a mensagem embaixo de cada campo recusado.
 */
(() => {
  'use strict';

  const painel = document.getElementById('centro-opcoes');
  if (!painel) {
    return;
  }
  document.addEventListener('click', (evento) => {
    const botao = evento.target.closest('a[href$="#centro-opcoes"]');
    if (botao) {
      evento.preventDefault();
      painel.showModal();
    } else if (evento.target.closest('#centro-opcoes [data-fechar]')) {
      painel.close();
    }
  });

  const erros = Object.entries(JSON.parse(painel.dataset.erros || '{}'));
  if (erros.length === 0) {
    return;
  }
  let primeiro = null;
  erros.forEach(([nome, mensagem]) => {
    const campo = painel.querySelector(`[name="jform[${nome}]"], [name="jform[${nome}][]"]`);
    const lugar = campo?.closest('.controls');
    if (!campo || !lugar) {
      return;
    }
    const aviso = document.createElement('div');
    aviso.className = 'form-control-feedback text-danger';
    aviso.id = `centro-opcoes-erro-${nome}`;
    aviso.textContent = mensagem;
    lugar.append(aviso);
    campo.classList.add('invalid');
    campo.setAttribute('aria-invalid', 'true');
    campo.setAttribute('aria-describedby', `${campo.getAttribute('aria-describedby') ?? ''} ${aviso.id}`.trim());
    primeiro = primeiro ?? campo;
  });
  painel.showModal();
  primeiro?.focus();
})();
