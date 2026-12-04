document.addEventListener('DOMContentLoaded', function () {

  // ---- Alerte après une action (données issues de #flash) ----
  var flash = document.getElementById('flash');
  if (flash) {
    var isSuccess = flash.dataset.icon === 'success';
    var lines = (flash.dataset.text || '').split('\n');
    var box = document.createElement('div');
    lines.forEach(function (line, i) {
      if (i > 0) box.appendChild(document.createElement('br'));
      box.appendChild(document.createTextNode(line));
    });
    Swal.fire({
      title: flash.dataset.title,
      html: box,
      icon: flash.dataset.icon,
      confirmButtonText: 'OK',
      buttonsStyling: false,
      customClass: {
        confirmButton: 'neb-swal-confirm'
      },
      timer: isSuccess ? 2800 : undefined,
      timerProgressBar: isSuccess
    });
  }

  // ---- Confirmation avant une action sensible ----
  document.querySelectorAll('form.js-confirm-delete').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      Swal.fire({
        title: form.dataset.title || 'Confirmation',
        text: form.dataset.text || '« ' + (form.dataset.name || '') + ' » sera définitivement supprimé.',
        icon: form.dataset.icon || 'warning',
        showCancelButton: true,
        reverseButtons: true,
        buttonsStyling: false,
        confirmButtonText: form.dataset.confirm || 'Confirmer',
        cancelButtonText: 'Annuler',
        customClass: {
          confirmButton: 'neb-swal-confirm',
          cancelButton: 'neb-swal-cancel'
        }
      }).then(function (result) {
        if (result.isConfirmed) form.submit();
      });
    });
  });
});
