/**
 * Tela Centro › Formulários, textos (RF-67): o diálogo de editar texto, com os marcadores como botões, a prévia e as
 * recusas de RN-122 e RN-124, e o diálogo "Editar bloco". Nada grava aqui: tudo vai em campos ocultos até Salvar.
 */
(() => {
  'use strict';

  const tela = document.getElementById('adminForm');
  const dialogo = document.getElementById('centro-texto');
  const dialogoDoBloco = document.getElementById('centro-bloco');
  if (!tela || !dialogo || !dialogoDoBloco) {
    return;
  }
  const texto = (chave, ...valores) => valores.reduce(
    (frase, valor) => frase.replace('%s', valor),
    Joomla.Text._(`COM_CENTRO_FORMULARIOS_${chave}`),
  );
  const em = (seletor) => dialogo.querySelector(seletor);
  const valor = em('[data-valor]');
  const exemplos = JSON.parse(dialogo.dataset.exemplos || '{}');
  const marcadoresDe = (frase) => [...new Set([...frase.matchAll(/\{([a-z][a-z0-9_]*)\}/g)].map((m) => m[1]))];
  const comChaves = (nomes) => nomes.map((nome) => `{${nome}}`).join(', ');
  let linha = null;
  let dados = null;

  // Mesmas regras da ConferenciaDoTexto, para "Aplicar" já sair desligado; o servidor confere de novo.
  const conferir = () => {
    const frase = valor.value;
    const usados = marcadoresDe(frase);
    const desconhecidos = usados.filter((nome) => !dados.marcadores.includes(nome));
    let erro = '';
    if (desconhecidos.length > 0) {
      erro = texto('MARCADOR_DESCONHECIDO', comChaves(desconhecidos), comChaves(dados.marcadores));
    } else if (dados.link && !usados.includes('link')) {
      erro = texto('SEM_LINK');
    }
    // Texto vazio volta ao padrão: não avisa de marcador tirado.
    const tirados = frase.trim() === '' ? [] : dados.marcadores.filter((nome) => !usados.includes(nome));
    em('[data-erro]').textContent = erro;
    em('[data-erro]').hidden = erro === '';
    em('[data-aviso]').textContent = tirados.length > 0 ? texto('TIRADO', comChaves(tirados)) : '';
    em('[data-aviso]').hidden = tirados.length === 0 || erro !== '';
    em('[data-previa]').textContent = frase.replace(/\{([a-z][a-z0-9_]*)\}/g, (marca, nome) => (
      dados.marcadores.includes(nome) ? (exemplos[nome] ?? marca) : marca
    ));
    valor.classList.toggle('is-invalid', erro !== '');
    em('[data-aplicar]').disabled = erro !== '';
  };

  const porMarcador = (nome) => {
    const marca = `{${nome}}`;
    const inicio = valor.selectionStart ?? valor.value.length;
    const fim = valor.selectionEnd ?? inicio;
    valor.value = valor.value.slice(0, inicio) + marca + valor.value.slice(fim);
    valor.focus();
    valor.setSelectionRange(inicio + marca.length, inicio + marca.length);
    conferir();
  };

  const abrirTexto = (tr) => {
    linha = tr;
    dados = JSON.parse(tr.dataset.dados);
    em('[data-titulo]').textContent = dados.nome;
    valor.value = tr.querySelector('[data-texto]').value || dados.padrao;
    valor.rows = dados.longo ? 4 : 2;
    const botoes = em('[data-marcadores]');
    botoes.replaceChildren(...dados.marcadores.map((nome) => {
      const botao = document.createElement('button');
      botao.type = 'button';
      botao.className = 'btn btn-outline-primary btn-sm font-monospace';
      botao.textContent = `{${nome}}`;
      botao.addEventListener('click', () => porMarcador(nome));
      return botao;
    }));
    em('[data-com-marcadores]').hidden = dados.marcadores.length === 0;
    conferir();
    dialogo.showModal();
  };

  // "Como está" com os marcadores destacados, como o servidor desenha (default_textos.php).
  const mostrar = (destino, frase) => {
    destino.replaceChildren();
    frase.split(/(\{[a-z][a-z0-9_]*\})/).forEach((pedaco, indice) => {
      if (indice % 2 === 1) {
        const codigo = document.createElement('code');
        codigo.textContent = pedaco;
        destino.append(codigo);
      } else {
        pedaco.split('\n').forEach((parte, n) => {
          if (n > 0) {
            destino.append(document.createElement('br'));
          }
          destino.append(parte);
        });
      }
    });
  };

  const aplicarTexto = () => {
    const frase = valor.value.trim();
    const mudado = frase === dados.padrao.trim() ? '' : frase.replace(/\r\n/g, '\n');
    linha.querySelector('[data-texto]').value = mudado;
    mostrar(linha.querySelector('[data-como-esta]'), mudado === '' ? dados.padrao : mudado);
    linha.classList.toggle('table-warning', mudado !== '');
    dialogo.close();
  };

  let bloco = null;
  const doBloco = (seletor) => dialogoDoBloco.querySelector(seletor);
  const abrirBloco = (secao) => {
    bloco = secao;
    const padrao = secao.dataset.padraoTitulo;
    doBloco('[data-titulo]').textContent = texto('BLOCO_DIALOGO', padrao);
    doBloco('[data-rotulo]').value = secao.querySelector('[data-bloco-rotulo]').value;
    doBloco('[data-rotulo]').placeholder = padrao;
    doBloco('[data-ajuda]').value = secao.querySelector('[data-bloco-ajuda]').value;
    doBloco('[data-dica]').textContent = texto('PADRAO_DO_TITULO', padrao);
    dialogoDoBloco.showModal();
  };
  const aplicarBloco = () => {
    const rotulo = doBloco('[data-rotulo]').value.trim();
    const ajuda = doBloco('[data-ajuda]').value.trim();
    bloco.querySelector('[data-bloco-rotulo]').value = rotulo;
    bloco.querySelector('[data-bloco-ajuda]').value = ajuda;
    bloco.querySelector('[data-nome]').textContent = rotulo || bloco.dataset.padraoTitulo;
    bloco.querySelector('.card-header').classList.toggle('table-warning', rotulo + ajuda !== '');
    dialogoDoBloco.close();
  };

  tela.addEventListener('click', (evento) => {
    const editarTexto = evento.target.closest('[data-editar-texto]');
    if (editarTexto) {
      abrirTexto(editarTexto.closest('tr'));
      return;
    }
    const editarBloco = evento.target.closest('[data-editar-bloco]');
    if (editarBloco) {
      abrirBloco(editarBloco.closest('section'));
    }
  });
  valor.addEventListener('input', conferir);
  em('[data-aplicar]').addEventListener('click', aplicarTexto);
  em('[data-padrao]').addEventListener('click', () => {
    valor.value = dados.padrao;
    conferir();
  });
  doBloco('[data-aplicar]').addEventListener('click', aplicarBloco);
  doBloco('[data-padrao]').addEventListener('click', () => {
    doBloco('[data-rotulo]').value = '';
    doBloco('[data-ajuda]').value = '';
  });
})();
