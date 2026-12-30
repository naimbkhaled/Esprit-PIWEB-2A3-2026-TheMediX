// THE MEDIX — Theme Switcher (DESIGN/dossier.js)
document.getElementById('theme')?.addEventListener('click', () => {
  localStorage.setItem('d', document.documentElement.classList.toggle('d') ? '1' : '0');
});
