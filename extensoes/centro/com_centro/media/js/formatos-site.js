/**
 * Formatos e avisos de data no navegador (RN-136, RN-138), com as regras do servidor (Dominio/Formatos).
 * data-formato="telefone|cep|valor|placas": o telefone e o CEP ganham o formato enquanto se digita no fim do campo;
 * todos o ganham ao sair do campo, e o que não está no formato fica marcado em vermelho, com a mensagem do servidor.
 * data-aviso-data="vencimento|ida|volta|passaporte|nascimento": aviso em laranja, que não segura o envio, ou erro
 * em vermelho, que segura. O servidor confere tudo de novo.
 */
(() => {
  'use strict';

  const opcoes = (window.Joomla && Joomla.getOptions && Joomla.getOptions('com_centro.formatos')) || {};
  const texto = (chave, padrao) => {
    const valor = window.Joomla && Joomla.Text ? Joomla.Text._(chave, '') : '';
    return valor || padrao;
  };
  const digitos = (v) => v.replace(/\D/g, '');
  const PLACA = /^([A-Z]{3})-?(\d)([A-Z\d])(\d{2})(?![A-Z\d])/;

  const telefoneAoDigitar = (v) => {
    if (v.trim().startsWith('+') || !/^[\d ()\-.]*$/.test(v)) {
      return v;
    }
    const d = digitos(v).slice(0, 11);
    if (d.length <= 2) {
      return d === '' ? '' : '(' + d;
    }
    const meio = d.length === 11 ? 7 : 6;
    return '(' + d.slice(0, 2) + ') ' + d.slice(2, meio) + (d.length > meio ? '-' + d.slice(meio) : '');
  };

  const cepAoDigitar = (v) => {
    const d = digitos(v).slice(0, 8);
    return d.length > 5 ? d.slice(0, 5) + '-' + d.slice(5) : d;
  };

  // Cada regra devolve o valor no formato, ou null quando o texto não está no formato.
  const formatos = {
    telefone: (v) => {
      if (v.startsWith('+')) {
        const n = digitos(v).length;
        return /^\+[\d ]+$/.test(v) && n >= 8 && n <= 15 ? v.replace(/^\+ +/, '+').replace(/ {2,}/g, ' ') : null;
      }
      const n = digitos(v).length;
      return /^[\d ()\-.]+$/.test(v) && (n === 10 || n === 11) ? telefoneAoDigitar(v) : null;
    },
    cep: (v) => (/^\d{5}-?\d{3}$/.test(v) ? cepAoDigitar(v) : null),
    valor: (v) => {
      const limpo = v.replace(/^R\$\s*/i, '').trim();
      if (!/^\d{1,3}(\.\d{3}){1,3}(,\d{1,2})?$/.test(limpo) && !/^\d{1,12}(,\d{1,2})?$/.test(limpo)) {
        return null;
      }
      const [reais, fracao = ''] = limpo.replace(/\./g, '').split(',');
      const centavos = Number(reais) * 100 + Number(fracao.padEnd(2, '0'));
      return centavos > 0 ? (centavos / 100).toLocaleString('pt-BR', { minimumFractionDigits: 2 }) : null;
    },
    placas: (v) => {
      const linhas = v.split(/\r?\n/).map((l) => l.trim()).filter((l) => l !== '');
      const saida = linhas.map((linha) => {
        const p = linha.toUpperCase().match(PLACA);
        return p ? p[1] + (/\d/.test(p[3]) ? '-' : '') + p[2] + p[3] + p[4] + linha.slice(p[0].length) : null;
      });
      return saida.length > 0 && !saida.includes(null) ? saida.join('\n') : null;
    },
  };

  // Mensagem junto do campo: tipo "erro" (vermelho, segura o envio), "aviso" (laranja) ou vazio (some).
  const mostrar = (campo, tipo, mensagem) => {
    let caixa = campo.parentElement.querySelector(':scope > .centro-aviso-campo[data-de="' + campo.name + '"]');
    if (!caixa && tipo) {
      caixa = document.createElement('div');
      caixa.dataset.de = campo.name;
      campo.after(caixa);
    }
    if (caixa) {
      caixa.className = 'centro-aviso-campo centro-aviso-campo--' + tipo;
      caixa.textContent = mensagem;
      caixa.hidden = !tipo;
    }
    const erro = tipo === 'erro' ? mensagem : '';
    campo.setCustomValidity(erro);
    campo.classList.toggle('is-invalid', erro !== '');
    if (erro) {
      campo.setAttribute('aria-invalid', 'true');
    } else if (campo.getAttribute('aria-invalid') === 'true' && !campo.classList.contains('invalid')) {
      campo.removeAttribute('aria-invalid');
    }
  };

  const conferirFormato = (campo) => {
    const v = campo.value.trim();
    const certo = v === '' ? '' : formatos[campo.dataset.formato](v);
    if (certo !== null && certo !== campo.value) {
      campo.value = certo;
    }
    mostrar(campo, certo === null ? 'erro' : '', certo === null ? opcoes[campo.dataset.formato] || '' : '');
  };

  const doisDigitos = (n) => String(n).padStart(2, '0');
  const hoje = () => {
    const d = new Date();
    return d.getFullYear() + '-' + doisDigitos(d.getMonth() + 1) + '-' + doisDigitos(d.getDate());
  };
  const brasileira = (iso) => iso.split('-').reverse().join('/');
  const daData = (form, tipo) => {
    const campo = form.querySelector('[data-aviso-data="' + tipo + '"]:not(:disabled)');
    return campo ? campo.value : '';
  };

  const datas = {
    vencimento: (v) => (v < hoje() ? ['aviso', texto('COM_CENTRO_SITE_AVISO_BOLETO', 'Este boleto venceu em %s.'
      + ' Confira antes de enviar.').replace('%s', brasileira(v))] : null),
    ida: (v) => {
      if (v < hoje()) {
        return ['erro', texto('COM_CENTRO_SITE_ERRO_IDA', 'A ida já passou. Escolha uma data a partir de hoje.')];
      }
      return v === hoje() ? ['aviso', texto('COM_CENTRO_SITE_AVISO_IDA_HOJE', 'A ida é hoje.')] : null;
    },
    volta: (v, form) => {
      const ida = daData(form, 'ida');
      return ida && v < ida ? ['erro', texto('COM_CENTRO_SITE_ERRO_VOLTA', 'A volta é antes da ida (%s).')
        .replace('%s', brasileira(ida))] : null;
    },
    passaporte: (v, form) => {
      const fim = daData(form, 'volta') || daData(form, 'ida');
      return fim && v < fim ? ['erro', texto('COM_CENTRO_SITE_ERRO_PASSAPORTE',
        'O passaporte vence antes da volta.')] : null;
    },
    nascimento: (v) => (v > hoje() ? ['erro', texto('COM_CENTRO_SITE_ERRO_NASCIMENTO',
      'O nascimento não pode ser no futuro.')] : null),
  };

  const conferirDatas = (form) => form.querySelectorAll('[data-aviso-data]').forEach((campo) => {
    const regra = datas[campo.dataset.avisoData];
    const resultado = regra && campo.value ? regra(campo.value, form) : null;
    mostrar(campo, resultado ? resultado[0] : '', resultado ? resultado[1] : '');
  });

  document.addEventListener('input', (evento) => {
    const campo = evento.target;
    const tipo = campo.dataset ? campo.dataset.formato : '';
    if (!formatos[tipo]) {
      return;
    }
    const noFim = campo.selectionStart === campo.value.length;
    const digitando = (evento.inputType || '').startsWith('insert');
    if (noFim && digitando && (tipo === 'telefone' || tipo === 'cep')) {
      campo.value = (tipo === 'telefone' ? telefoneAoDigitar : cepAoDigitar)(campo.value);
    }
    if (campo.classList.contains('is-invalid') && formatos[tipo](campo.value.trim()) !== null) {
      mostrar(campo, '', '');
    }
  });

  document.addEventListener('change', (evento) => {
    const campo = evento.target;
    if (campo.dataset && formatos[campo.dataset.formato]) {
      conferirFormato(campo);
    }
    if (campo.dataset && campo.dataset.avisoData && campo.form) {
      conferirDatas(campo.form);
    }
  });

  const comecar = () => document.querySelectorAll('form').forEach((form) => {
    if (form.querySelector('[data-aviso-data]')) {
      conferirDatas(form);
    }
  });
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', comecar);
  } else {
    comecar();
  }
})();
