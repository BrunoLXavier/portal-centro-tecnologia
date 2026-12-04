/**
 * "A unidade em números" (RN-46, achado 76, resposta 2A): quando o bloco aparece na tela, cada número conta de 0
 * até o valor, uma vez, em cerca de 1,5 s. Só o número conta; "+", "mil" e o resto do texto ficam fixos.
 * Quem pediu menos movimento no sistema vê o número direto (RN-84).
 */
(() => {
  const DURACAO = 1500;
  const valores = [...document.querySelectorAll('.numero__valor')];
  if (valores.length === 0 || window.matchMedia('(prefers-reduced-motion: reduce)').matches
    || !('IntersectionObserver' in window)) {
    return;
  }
  // O primeiro número do texto, com ponto de milhar ou vírgula decimal (682, 1.200, 2,5).
  const partes = (texto) => {
    const achado = /\d[\d.]*(,\d+)?/.exec(texto);
    if (achado === null) {
      return null;
    }
    const decimais = achado[1] ? achado[1].length - 1 : 0;
    const alvo = Number(achado[0].replace(/\./g, '').replace(',', '.'));
    return { antes: texto.slice(0, achado.index), depois: texto.slice(achado.index + achado[0].length), alvo, decimais };
  };
  const formatar = (v, decimais) => v.toLocaleString('pt-BR', {
    minimumFractionDigits: decimais,
    maximumFractionDigits: decimais,
  });
  const contar = (elemento) => {
    const p = partes(elemento.textContent.trim());
    if (p === null) {
      return;
    }
    const final = elemento.textContent;
    const inicio = performance.now();
    const passo = (agora) => {
      const t = Math.min(1, (agora - inicio) / DURACAO);
      const suave = 1 - (1 - t) ** 3;
      elemento.textContent = `${p.antes}${formatar(p.alvo * suave, p.decimais)}${p.depois}`;
      if (t < 1) {
        requestAnimationFrame(passo);
      } else {
        elemento.textContent = final;
      }
    };
    requestAnimationFrame(passo);
  };
  const observador = new IntersectionObserver((entradas) => {
    entradas.filter((e) => e.isIntersecting).forEach((e) => {
      observador.unobserve(e.target);
      contar(e.target);
    });
  }, { threshold: 0.6 });
  valores.forEach((v) => observador.observe(v));
})();
