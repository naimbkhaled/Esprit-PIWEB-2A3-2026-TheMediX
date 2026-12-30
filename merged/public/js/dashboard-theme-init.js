(function () {
  try {
    if (localStorage.getItem('d') === '1') {
      document.documentElement.classList.add('d');
    }
  } catch (e) {}
})();
