/**
 * Visitas por dia (RN-166): a marca de conflito mostra o balão com a outra visita ao passar o mouse, ao receber o foco
 * do teclado ou ao tocar (o clique alterna). Esc fecha. Sem este script, o balão fica oculto e o aviso some da tela,
 * mas a edição da visita mostra o conflito.
 */
(() => {
  document.querySelectorAll('[data-conflito]').forEach((marca) => {
    const botao = marca.querySelector('button');
    const balao = marca.querySelector('.centro-conflito__balao');
    if (!botao || !balao) {
      return;
    }
    let preso = false;
    const mostrar = (sim) => {
      balao.hidden = !sim;
      botao.setAttribute('aria-expanded', sim ? 'true' : 'false');
    };
    marca.addEventListener('mouseenter', () => mostrar(true));
    marca.addEventListener('mouseleave', () => mostrar(preso || marca.contains(document.activeElement)));
    marca.addEventListener('focusin', () => mostrar(true));
    marca.addEventListener('focusout', (evento) => {
      if (!marca.contains(evento.relatedTarget)) {
        preso = false;
        mostrar(false);
      }
    });
    botao.addEventListener('click', () => {
      preso = !preso;
      mostrar(preso);
    });
    marca.addEventListener('keydown', (evento) => {
      if (evento.key === 'Escape') {
        preso = false;
        mostrar(false);
        botao.focus();
      }
    });
  });
})();
