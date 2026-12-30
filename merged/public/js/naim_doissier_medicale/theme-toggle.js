if (localStorage.getItem('d') === '1') {
  document.documentElement.classList.add('d');
}

document.addEventListener('DOMContentLoaded', function () {
  var btn = document.getElementById('theme');
  if (btn) {
    btn.addEventListener('click', function () {
      localStorage.setItem('d', document.documentElement.classList.toggle('d') ? '1' : '0');
    });
  }
});
