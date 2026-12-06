/**
 * Preencher no site (RN-156, RN-158): o PDF gerado no campo de arquivo. Sem assinatura, ele vai no envio por um
 * oculto jform[gerados][<campo>][]; com assinatura, só fica para baixar e assinar. A janela é a do modelo-janela.js.
 */
(() => {
  'use strict';

  const { opcoes, texto, criar, postar, abrir } = window.CentroModelos;
  const hora = () => new Date().toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
  // Os valores da vez anterior, por campo, para o Refazer.
  const anteriores = new Map();

  // O campo de arquivo da faixa: o gerado sem assinatura conta como o arquivo, então o campo deixa de ser exigido.
  const exigirArquivo = (faixa, exigir) => {
    const arquivo = faixa.parentElement.querySelector('input[type="file"]');
    if (!arquivo || (!exigir && !arquivo.required) || (exigir && arquivo.dataset.eraObrigatorio !== '1')) {
      return;
    }
    arquivo.dataset.eraObrigatorio = '1';
    arquivo.required = exigir;
    arquivo.classList.toggle('required', exigir);
  };

  const acao = (rotulo, aoClicar, href) => {
    const el = criar(href ? 'a' : 'button', href ? '' : 'btn btn-link', rotulo);
    if (href) {
      el.href = href;
      el.target = '_blank';
      el.rel = 'noopener';
    } else {
      el.type = 'button';
      el.addEventListener('click', aoClicar);
    }
    return el;
  };

  const mostrarGerado = (faixa, resposta) => {
    const lugar = faixa.querySelector('.centro-modelo__gerado');
    const campo = faixa.dataset.campo;
    const assinatura = Boolean(resposta.assinatura);
    const ver = opcoes.base.replace('format=raw&', '') + 'ver&id=' + resposta.id;
    const caixa = criar('div', 'centro-gerado' + (assinatura ? ' centro-gerado--assinar' : ''));
    const nome = criar('div', 'centro-gerado__nome', faixa.dataset.nome + '.pdf');
    const detalhe = assinatura ? texto('ASSINAR_AVISO').replace('%s', hora())
      : texto('GERADO_AS').replace('%s', hora()) + ' · ' + texto(resposta.paginas === 1 ? 'PAGINA' : 'PAGINAS')
        .replace('%d', resposta.paginas);
    nome.append(criar('small', '', detalhe));
    const refazer = acao(texto('REFAZER'), () => abrir(faixa, anteriores.get(faixa), (r, v) => gerado(faixa, r, v)));
    caixa.append(criar('span', 'centro-gerado__pdf', 'PDF'), nome, acao(texto(assinatura ? 'ASSINAR' : 'VER'),
      null, ver), refazer);
    lugar.replaceChildren(caixa);
    if (assinatura) {
      const passos = criar('ol', 'centro-gerado__passos');
      passos.append(criar('li', 'centro-gerado__feito', texto('PASSO_1')), criar('li', '', texto('PASSO_2')),
        criar('li', '', texto('PASSO_3')));
      lugar.append(passos);
      return;
    }
    const oculto = criar('input');
    oculto.type = 'hidden';
    oculto.name = 'jform[gerados][' + campo + '][]';
    oculto.value = String(resposta.id);
    caixa.append(acao(texto('TIRAR'), () => {
      lugar.replaceChildren();
      exigirArquivo(faixa, true);
      faixa.querySelector('[data-modelo-preencher]')?.focus();
    }), oculto);
    exigirArquivo(faixa, false);
  };

  const gerado = (faixa, resposta, valores) => {
    anteriores.set(faixa, valores);
    mostrarGerado(faixa, resposta);
  };

  // O PDF que estava no envio recusado volta ao campo (o servidor só o devolve se ainda for desta sessão).
  const comecar = () => document.querySelectorAll('.centro-modelo[data-gerado]').forEach((faixa) => {
    mostrarGerado(faixa, JSON.parse(faixa.dataset.gerado));
  });
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', comecar);
  } else {
    comecar();
  }

  // RN-158: a versão nova entra no pedido, e a página mostra a lista atualizada; com assinatura, só baixa.
  const corrigir = async (faixa) => {
    const { situacao, corpo } = await postar('anteriores', { documento: faixa.dataset.documento });
    if (situacao !== 200) {
      faixa.querySelector('.centro-modelo__gerado').textContent = corpo.mensagem || texto('FALHOU');
      return;
    }
    abrir(faixa, corpo.valores, (resposta) => {
      if (resposta.assinatura) {
        mostrarGerado(faixa, resposta);
      } else {
        window.location.reload();
      }
    });
  };

  document.addEventListener('click', (evento) => {
    const botao = evento.target.closest('[data-modelo-preencher], [data-modelo-corrigir]');
    const faixa = botao ? botao.closest('.centro-modelo') : null;
    if (faixa && botao.hasAttribute('data-modelo-corrigir')) {
      corrigir(faixa);
    } else if (faixa) {
      abrir(faixa, anteriores.get(faixa), (resposta, valores) => gerado(faixa, resposta, valores));
    }
  });
})();
