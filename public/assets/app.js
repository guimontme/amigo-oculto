// Cópia alternativa para quando navigator.clipboard não existe (ex.: acesso por HTTP).
function copyFallback(text) {
  const area = document.createElement('textarea');
  area.value = text;
  area.className = 'offscreen';
  document.body.appendChild(area);
  area.select();
  const ok = document.execCommand('copy');
  area.remove();
  return ok;
}

document.addEventListener('click', async (ev) => {
  const btn = ev.target.closest('[data-copy]');
  if (!btn) return;
  let ok = true;
  try {
    await navigator.clipboard.writeText(btn.dataset.copy);
  } catch (e) {
    ok = copyFallback(btn.dataset.copy);
  }
  const old = btn.dataset.label || (btn.dataset.label = btn.textContent);
  btn.textContent = ok ? 'Copiado!' : 'Não foi possível copiar';
  setTimeout(() => (btn.textContent = old), 1500);
});

// "Selecionar todos"
document.addEventListener('change', (ev) => {
  const name = ev.target.dataset.selectAll;
  if (!name) return;
  document.querySelectorAll(`input[name="${name}"]`).forEach((c) => (c.checked = ev.target.checked));
});
