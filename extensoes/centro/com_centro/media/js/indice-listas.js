/**
 * Listas de opções (RN-164): a busca da coluna deixa só as listas cujo nome contém o texto, sem diferença de acento
 * nem de maiúscula, e esconde o assunto que ficou sem lista. Sem este script, a coluna mostra todas.
 */
(() => {
  const semAcento = (texto) => texto.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();

  document.querySelectorAll('[data-indice-listas]').forEach((coluna) => {
    const busca = coluna.querySelector('[data-indice-busca]');
    const vazio = coluna.querySelector('[data-indice-vazio]');
    if (!busca) {
      return;
    }
    const filtrar = () => {
      const procura = semAcento(busca.value);
      let achou = 0;
      coluna.querySelectorAll('[data-indice-grupo]').forEach((grupo) => {
        let noGrupo = 0;
        grupo.querySelectorAll('[data-indice-item]').forEach((item) => {
          const mostra = procura === '' || semAcento(item.querySelector('span').textContent).includes(procura);
          item.hidden = !mostra;
          noGrupo += mostra ? 1 : 0;
        });
        grupo.hidden = noGrupo === 0;
        achou += noGrupo;
      });
      if (vazio) {
        vazio.hidden = achou > 0;
      }
    };
    busca.addEventListener('input', filtrar);
    // A busca fica dentro do formulário da tela: Enter não envia.
    busca.addEventListener('keydown', (evento) => {
      if (evento.key === 'Enter') {
        evento.preventDefault();
      }
    });
  });
})();
