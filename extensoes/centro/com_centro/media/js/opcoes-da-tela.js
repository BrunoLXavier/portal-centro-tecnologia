/**
 * O botão Opções da barra (RN-170) abre o painel lateral da tela; Fechar e Cancelar o fecham sem gravar.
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
})();
