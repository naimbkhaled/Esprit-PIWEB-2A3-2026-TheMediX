document.getElementById('theme')?.addEventListener('click', () => {
  localStorage.setItem('d', document.documentElement.classList.toggle('d') ? '1' : '0');
});