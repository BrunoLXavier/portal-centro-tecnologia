/**
 * RN-171: da primeira vez que a lista abre neste navegador, esconde as colunas do cabeçalho marcadas com
 * data-centro-oculta, gravando a escolha no mesmo lugar que o seletor "Colunas" do Joomla lê. Depois disso, vale o
 * que a pessoa escolher no seletor, mesmo que mostre tudo.
 */
(() => {
  const tabela = document.getElementById(document.currentScript?.dataset.tabela ?? '');
  const nome = tabela?.dataset.name;
  if (!nome) {
    return;
  }
  const marca = `centro-colunas-${nome}`;
  const chave = `joomla-tablecolumns-${nome}`;
  try {
    if (localStorage.getItem(marca) !== null) {
      return;
    }
    const ocultas = [...tabela.querySelector('thead tr').children]
      .map((celula, indice) => (celula.hasAttribute('data-centro-oculta') ? indice : -1))
      .filter((indice) => indice >= 0);
    if (localStorage.getItem(chave) === null && ocultas.length > 0) {
      localStorage.setItem(chave, ocultas.join(','));
    }
    localStorage.setItem(marca, '1');
  } catch {
    // Sem localStorage, a lista abre com todas as colunas, como antes.
  }
})();
