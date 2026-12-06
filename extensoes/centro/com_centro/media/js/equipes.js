/**
 * Unidades e equipes (RN-165): a busca procura no nome da unidade, da coordenação e do gestor, sem diferença de acento
 * nem de maiúscula, e abre as unidades que acham algo. Quem casa leva junto o que está dentro: a unidade mostra tudo,
 * a coordenação mostra os gestores dela. As unidades despublicadas só aparecem com a caixa marcada.
 */
(() => {
  const semAcento = (texto) => texto.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
  const tela = document.querySelector('[data-equipes]');
  if (!tela) {
    return;
  }
  const busca = tela.querySelector('[data-equipes-busca]');
  const inativas = tela.querySelector('[data-equipes-inativas]');
  const vazio = tela.querySelector('[data-equipes-vazio]');
  const ramos = [...tela.querySelectorAll('[data-equipes-ramo]')];
  const texto = (elemento, seletor) => semAcento(elemento.querySelector(seletor)?.textContent ?? '');

  // Mostra os itens do ramo que casam com a procura e diz se algum casou.
  const filtrarRamo = (ramo, procura) => {
    const casa = (valor) => procura === '' || valor.includes(procura);
    const daUnidade = procura !== '' && casa(texto(ramo, 'summary [data-equipes-texto]'));
    let algum = daUnidade;
    ramo.querySelectorAll('.centro-equipe__corpo > ul > [data-equipes-item]').forEach((pessoa) => {
      pessoa.hidden = !(daUnidade || casa(texto(pessoa, '[data-equipes-texto]')));
      algum = algum || !pessoa.hidden;
    });
    ramo.querySelectorAll('.centro-equipe__coordenacao').forEach((coordenacao) => {
      const daCoordenacao = daUnidade || casa(texto(coordenacao, ':scope > p [data-equipes-texto]'));
      let pessoas = false;
      coordenacao.querySelectorAll('li[data-equipes-item]').forEach((pessoa) => {
        pessoa.hidden = !(daCoordenacao || casa(texto(pessoa, '[data-equipes-texto]')));
        pessoas = pessoas || !pessoa.hidden;
      });
      coordenacao.hidden = !(daCoordenacao || pessoas);
      algum = algum || !coordenacao.hidden;
    });

    return procura === '' || algum;
  };

  const filtrar = () => {
    const procura = semAcento(busca?.value ?? '');
    const comInativas = inativas?.checked ?? false;
    let achou = 0;
    ramos.forEach((ramo) => {
      const linha = ramo.closest('[data-equipes-unidade]') ?? ramo;
      const casou = filtrarRamo(ramo, procura);
      linha.hidden = !casou || (linha.hasAttribute('data-equipes-inativa') && !comInativas);
      if (procura !== '' && casou) {
        ramo.open = true;
      }
      achou += linha.hidden ? 0 : 1;
    });
    if (vazio) {
      vazio.hidden = achou > 0 || ramos.length === 0;
    }
  };

  busca?.addEventListener('input', filtrar);
  // A busca fica dentro do formulário da tela: Enter não envia.
  busca?.addEventListener('keydown', (evento) => {
    if (evento.key === 'Enter') {
      evento.preventDefault();
    }
  });
  inativas?.addEventListener('change', filtrar);
  tela.querySelector('[data-equipes-abrir]')?.addEventListener('click', () => ramos.forEach((r) => { r.open = true; }));
  tela.querySelector('[data-equipes-fechar]')?.addEventListener('click', () => ramos.forEach((r) => { r.open = false; }));
  filtrar();
})();
