/**
 * Decide, antes de a página aparecer, se esta é a primeira visita do dia neste navegador (RN-80).
 * Roda no head, sem defer, para o palco já nascer com a altura certa e a página não pular.
 * Qualquer falha ao ler ou gravar o armazenamento conta como visita seguinte.
 */
(() => {
  const agora = new Date();
  const hoje = [agora.getFullYear(), agora.getMonth() + 1, agora.getDate()]
    .map((n) => String(n).padStart(2, '0')).join('-');
  let primeira = false;
  try {
    primeira = window.localStorage.getItem('centro.ultimaVisita') !== hoje;
    window.localStorage.setItem('centro.ultimaVisita', hoje);
  } catch (e) {
    primeira = false;
  }
  document.documentElement.classList.add(primeira ? 'primeira-visita' : 'visita-seguinte');
})();
