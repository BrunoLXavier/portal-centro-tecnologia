/**
 * Tela Centro › Formulários (RF-63): arrastar blocos e campos só dentro da própria lista, com Subir e Descer para o
 * teclado (RN-83), e o diálogo de editar campo (tela 3). Nada grava aqui: tudo vai em campos ocultos até Salvar.
 */
(() => {
  'use strict';

  const tela = document.getElementById('adminForm');
  const dialogo = document.getElementById('centro-campo');
  if (!tela || !dialogo) {
    return;
  }
  const texto = (chave, ...valores) => valores.reduce(
    (frase, valor) => frase.replace('%s', valor),
    Joomla.Text._(`COM_CENTRO_FORMULARIOS_${chave}`),
  );
  const numero = (valor) => (valor === '' || valor === undefined ? '' : Number(valor).toLocaleString('pt-BR'));
  const em = (seletor) => dialogo.querySelector(seletor);
  const ehItem = (elemento) => elemento && elemento.matches('[data-item]');

  // A ordem guardada é a posição no catálogo de quem ocupava o lugar: quem não se moveu não vira ajuste.
  const renumerar = (lista) => {
    const ordens = [...lista.children].filter(ehItem).map((item) => item.querySelector('[data-ordem]'));
    const valores = ordens.map((ordem) => Number(ordem.value)).sort((a, b) => a - b);
    ordens.forEach((ordem, posicao) => { ordem.value = String(valores[posicao]); });
  };

  const vizinho = (item, passo) => {
    let irmao = passo < 0 ? item.previousElementSibling : item.nextElementSibling;
    while (irmao && !ehItem(irmao)) {
      irmao = passo < 0 ? irmao.previousElementSibling : irmao.nextElementSibling;
    }
    return irmao;
  };

  const mover = (item, passo) => {
    const irmao = vizinho(item, passo);
    if (irmao) {
      item.parentElement.insertBefore(item, passo < 0 ? irmao : irmao.nextElementSibling);
      renumerar(item.parentElement);
    }
  };

  let arrastado = null;
  tela.addEventListener('dragstart', (evento) => {
    if (ehItem(evento.target)) {
      arrastado = evento.target;
      evento.dataTransfer.effectAllowed = 'move';
      evento.dataTransfer.setData('text/plain', '');
    }
  });
  tela.addEventListener('dragover', (evento) => {
    if (!arrastado) {
      return;
    }
    let alvo = evento.target.closest('[data-item]');
    while (alvo && alvo.parentElement !== arrastado.parentElement) {
      alvo = alvo.parentElement.closest('[data-item]');
    }
    if (!alvo) {
      return;
    }
    evento.preventDefault();
    if (alvo !== arrastado) {
      const caixa = alvo.getBoundingClientRect();
      const depois = evento.clientY > caixa.top + caixa.height / 2;
      arrastado.parentElement.insertBefore(arrastado, depois ? alvo.nextElementSibling : alvo);
    }
  });
  tela.addEventListener('dragend', () => {
    if (arrastado) {
      renumerar(arrastado.parentElement);
    }
    arrastado = null;
  });

  let linha = null;
  const caixasDeLimite = () => [...dialogo.querySelectorAll('div[data-limite]')];

  const conferir = () => {
    const conta = em('[data-conta]');
    const arquivos = em('#centro-campo-arquivos');
    const megabytes = em('#centro-campo-megabytes');
    const anexo = !arquivos.closest('[data-limite]').hidden;
    let acima = false;
    if (anexo && arquivos.value !== '' && megabytes.value !== '') {
      const soma = Number(arquivos.value) * Number(megabytes.value);
      const porEnvio = Number(dialogo.dataset.porEnvio);
      acima = soma > porEnvio;
      conta.textContent = texto(
        (acima ? 'CONTA_ACIMA' : 'CONTA_OK') + (Number(arquivos.value) === 1 ? '_1' : ''),
        numero(arquivos.value),
        numero(megabytes.value),
        numero(soma),
        numero(porEnvio),
      );
      conta.className = `alert py-2 ${acima ? 'alert-danger' : 'alert-success'}`;
    }
    conta.hidden = !anexo;
    const invalido = caixasDeLimite().some((caixa) => !caixa.hidden && !caixa.querySelector('input').checkValidity());
    em('[data-aplicar]').disabled = acima || invalido;
  };

  const preencher = (dados, valores) => {
    em('input[data-rotulo]').value = valores.rotulo;
    em('input[data-rotulo]').placeholder = dados.rotulo;
    em('textarea[data-ajuda]').value = valores.ajuda;
    em('textarea[data-ajuda]').placeholder = dados.ajuda;
    em('[data-aparece]').checked = valores.aparece;
    em('[data-aparece]').disabled = dados.travado;
    em('[data-obrigatorio]').checked = valores.obrigatorio;
    em('[data-obrigatorio]').disabled = dados.travado && dados.obrigatorio;
    caixasDeLimite().forEach((caixa) => {
      const chave = caixa.dataset.limite;
      const entrada = caixa.querySelector('input');
      const teto = dados.teto[chave] ?? '';
      caixa.hidden = !dados.limites.includes(chave);
      entrada.value = caixa.hidden ? '' : (valores.limites[chave] ?? '');
      entrada.min = chave === 'minimo' ? teto : (chave === 'maximo' ? '' : 1);
      entrada.max = chave === 'minimo' ? '' : teto;
      const padrao = dados.padrao[chave] ?? teto;
      caixa.querySelector('[data-dica]').textContent = texto('PADRAO_TETO', numero(padrao), numero(teto));
    });
    conferir();
  };

  const abrir = (tr) => {
    linha = tr;
    em('[data-titulo]').textContent = tr.querySelector('[data-nome]').textContent;
    preencher(JSON.parse(tr.dataset.dados), {
      rotulo: tr.querySelector('[data-rotulo]').value,
      ajuda: tr.querySelector('[data-ajuda]').value,
      aparece: tr.querySelector('[data-aparece]').checked,
      obrigatorio: tr.querySelector('[data-obrigatorio]').checked,
      limites: Object.fromEntries([...tr.querySelectorAll('input[data-limite]')]
        .map((entrada) => [entrada.dataset.limite, entrada.value])),
    });
    dialogo.showModal();
  };

  const resumir = (dados, digitados) => {
    const preenchidos = Object.entries(digitados).filter(([, valor]) => valor !== '');
    const valores = { ...dados.teto, ...Object.fromEntries(preenchidos) };
    const resumos = {
      texto: () => texto('LIMITE_CARACTERES', numero(valores.caracteres)),
      texto_longo: () => texto('LIMITE_CARACTERES', numero(valores.caracteres)),
      numero: () => texto('LIMITE_NUMERO', numero(valores.minimo), numero(valores.maximo)),
      anexo: () => texto(
        Number(valores.arquivos) === 1 ? 'LIMITE_ARQUIVO' : 'LIMITE_ARQUIVOS',
        numero(valores.arquivos),
        numero(valores.megabytes),
      ),
    };
    return resumos[dados.tipo] ? resumos[dados.tipo]() : '';
  };

  const aplicar = () => {
    const dados = JSON.parse(linha.dataset.dados);
    linha.querySelector('[data-rotulo]').value = em('input[data-rotulo]').value.trim();
    linha.querySelector('[data-ajuda]').value = em('textarea[data-ajuda]').value.trim();
    if (!dados.travado) {
      linha.querySelector('[data-aparece]').checked = em('[data-aparece]').checked;
    }
    if (!(dados.travado && dados.obrigatorio)) {
      linha.querySelector('[data-obrigatorio]').checked = em('[data-obrigatorio]').checked;
    }
    const valores = {};
    dados.limites.forEach((chave) => {
      valores[chave] = em(`#centro-campo-${chave}`).value;
      linha.querySelector(`input[data-limite="${chave}"]`).value = valores[chave];
    });
    linha.querySelector('[data-nome]').textContent = linha.querySelector('[data-rotulo]').value || dados.rotulo;
    const resumo = resumir(dados, valores);
    if (resumo !== '') {
      linha.querySelector('[data-resumo]').textContent = resumo;
    }
    linha.classList.add('table-warning');
    dialogo.close();
  };

  tela.addEventListener('click', (evento) => {
    const botao = evento.target.closest('[data-mover]');
    if (botao) {
      mover(botao.closest('[data-item]'), Number(botao.dataset.mover));
      return;
    }
    // Clicar em qualquer ponto da linha abre a edição (RN-169), menos nas chaves de Aparece e Obrigatório.
    const linhaClicada = evento.target.closest('tr[data-campo]');
    if (linhaClicada && (evento.target.closest('[data-editar]') || !evento.target.closest('.form-check, button'))) {
      abrir(linhaClicada);
    }
  });
  dialogo.addEventListener('input', conferir);
  em('[data-aplicar]').addEventListener('click', aplicar);
  em('[data-padrao]').addEventListener('click', () => {
    const dados = JSON.parse(linha.dataset.dados);
    preencher(dados, {
      rotulo: '',
      ajuda: '',
      aparece: true,
      obrigatorio: dados.obrigatorio,
      limites: Object.fromEntries(Object.entries(dados.padrao).map(([chave, valor]) => [chave, String(valor)])),
    });
  });
})();
