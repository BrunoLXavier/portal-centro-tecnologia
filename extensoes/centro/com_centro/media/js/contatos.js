/**
 * Página Contatos (RN-143): a lista de coordenações mostra só as da unidade escolhida. Trocar a unidade desfaz a
 * coordenação de outra unidade. Sem este script, os dois filtros continuam valendo no envio.
 */
(() => {
  document.querySelectorAll('form[data-contatos]').forEach((formulario) => {
    const unidade = formulario.querySelector('[name="unidade"]');
    const coordenacao = formulario.querySelector('[name="coordenacao"]');
    if (!unidade || !coordenacao) {
      return;
    }
    const acompanhar = () => {
      [...coordenacao.options].forEach((opcao) => {
        const outra = unidade.value !== '' && opcao.dataset.unidade && opcao.dataset.unidade !== unidade.value;
        opcao.hidden = Boolean(outra);
        opcao.disabled = Boolean(outra);
        if (outra && opcao.selected) {
          coordenacao.value = '';
        }
      });
    };
    unidade.addEventListener('change', acompanhar);
    acompanhar();
  });
})();
