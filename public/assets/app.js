document.addEventListener('click', async (ev) => {
  const btn = ev.target.closest('[data-copy]');
  if (!btn) return;
  try {
    await navigator.clipboard.writeText(btn.dataset.copy);
    const old = btn.textContent;
    btn.textContent = 'Copiado!';
    setTimeout(() => (btn.textContent = old), 1500);
  } catch (e) {
    btn.previousElementSibling?.select();
  }
});
