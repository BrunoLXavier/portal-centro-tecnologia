/**
 * Menu da página inicial (RN-45, RN-126): o servidor não vê a âncora nem a rolagem e marca só o primeiro bloco.
 * Aqui, o item marcado (aria-current) acompanha o bloco que está no alto da tela, abaixo da barra, no menu do computador e
 * no do celular; no fim da página, vale o último bloco, que pode ser curto demais para chegar à barra.
 */
(() => {
  const links = [...document.querySelectorAll('.barra a.barra__item, .barra a.barra__nav-item')];
  const blocos = [...new Set(links.map((a) => a.hash.slice(1)))]
    .map((id) => document.getElementById(id))
    .filter(Boolean);
  const barra = document.querySelector('.barra');
  if (blocos.length === 0 || barra === null) {
    return;
  }
  let atual = null;
  let pedido = false;

  function marcar() {
    pedido = false;
    // O bloco vale quando o título passa do primeiro terço da área visível abaixo da barra.
    const topo = barra.getBoundingClientRect().bottom;
    const linha = topo + (window.innerHeight - topo) / 3;
    const noFim = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2;
    const bloco = noFim ? blocos[blocos.length - 1]
      : blocos.filter((b) => b.getBoundingClientRect().top <= linha).pop() || blocos[0];
    if (bloco === atual) {
      return;
    }
    atual = bloco;
    links.forEach((a) => {
      if (a.hash === `#${bloco.id}`) {
        a.setAttribute('aria-current', 'page');
      } else {
        a.removeAttribute('aria-current');
      }
    });
  }

  const pedir = () => {
    if (!pedido) {
      pedido = true;
      window.requestAnimationFrame(marcar);
    }
  };
  window.addEventListener('scroll', pedir, { passive: true });
  window.addEventListener('resize', pedir);
  window.addEventListener('hashchange', pedir);
  marcar();
})();
