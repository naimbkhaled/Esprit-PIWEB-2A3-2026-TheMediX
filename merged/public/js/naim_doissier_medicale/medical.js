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
      if (form.dataset.naimValidate === 'deactivate') {
        var pw = form.querySelector('[name="password"]');
        clearNaimErrors(form);
        if (pw && pw.value === '') {
          e.preventDefault();
          addNaimError(pw, 'Le mot de passe est obligatoire pour confirmer.');
          pw.focus();
          return;
        }
      }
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

  // ---- Contrôle de saisie JS (non-HTML) ----
  function clearNaimErrors(form) {
    form.querySelectorAll('.js-naim-err').forEach(function (el) { el.remove(); });
    form.querySelectorAll('.is-invalid').forEach(function (el) { el.classList.remove('is-invalid'); });
  }
  function addNaimError(field, msg) {
    if (!field || !msg) return;
    field.classList.add('is-invalid');
    var d = document.createElement('div');
    d.className = 'invalid-feedback d-block js-naim-err';
    d.textContent = msg;
    field.parentElement.appendChild(d);
  }

  document.querySelectorAll('form[data-naim-validate]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      clearNaimErrors(form);
      var firstErr = null;
      var fail = function (el, msg) {
        addNaimError(el, msg);
        if (!firstErr) firstErr = el;
      };
      var kind = form.dataset.naimValidate;

      if (kind === 'dossier') {
        var taille = form.querySelector('#taille_cm');
        var poids = form.querySelector('#poids_kg');
        var dn = form.querySelector('#date_naissance');
        var tel = form.querySelector('#telephone');
        var telU = form.querySelector('#contact_urgence_tel');
        var numAss = form.querySelector('#numero_assurance');
        if (taille && taille.value.trim() !== '') {
          var tv = taille.value.trim();
          if (!/^\d+$/.test(tv) || +tv < 30 || +tv > 250) fail(taille, 'La taille doit être comprise entre 30 et 250 cm.');
        }
        if (poids && poids.value.trim() !== '') {
          var pv = poids.value.trim();
          if (!/^\d+(\.\d+)?$/.test(pv) || +pv < 1 || +pv > 500) fail(poids, 'Le poids doit être compris entre 1 et 500 kg.');
        }
        if (dn && dn.value.trim() !== '') {
          var dv = dn.value.trim();
          var today = new Date().toISOString().slice(0, 10);
          if (!/^\d{4}-\d{2}-\d{2}$/.test(dv) || dv > today || dv < '1900-01-01') {
            fail(dn, 'Date de naissance invalide.');
          }
        }
        var phoneRx = /^[0-9+\s().-]{6,20}$/;
        if (tel && tel.value.trim() !== '' && (!phoneRx.test(tel.value.trim()) || tel.value.replace(/\D/g, '').length < 6)) {
          fail(tel, 'Numéro de téléphone invalide.');
        }
        if (telU && telU.value.trim() !== '' && (!phoneRx.test(telU.value.trim()) || telU.value.replace(/\D/g, '').length < 6)) {
          fail(telU, "Numéro de téléphone d'urgence invalide.");
        }
        if (numAss && numAss.value.trim() !== '' && !/^[A-Za-z0-9\- ]{1,50}$/.test(numAss.value.trim())) {
          fail(numAss, "Numéro d'assurance invalide.");
        }
      } else if (kind === 'antecedent') {
        var titre = form.querySelector('[name="titre"]');
        var dateEv = form.querySelector('[name="date_evenement"]');
        var desc = form.querySelector('[name="description"]');
        var tv = titre ? titre.value.trim() : '';
        if (tv === '' || tv.length > 150) fail(titre, 'Le titre est obligatoire (150 caractères maximum).');
        if (dateEv && dateEv.value.trim() !== '') {
          var today = new Date().toISOString().slice(0, 10);
          if (!/^\d{4}-\d{2}-\d{2}$/.test(dateEv.value.trim()) || dateEv.value.trim() > today) {
            fail(dateEv, 'La date ne peut pas être dans le futur.');
          }
        }
        if (desc && desc.value.trim().length > 2000) fail(desc, '2000 caractères maximum.');
      } else if (kind === 'note') {
        var motif = form.querySelector('[name="motif"]');
        var diag = form.querySelector('[name="diagnostic"]');
        var presc = form.querySelector('[name="prescription"]');
        var mv = motif ? motif.value.trim() : '';
        if (mv === '' || mv.length > 200) fail(motif, 'Le motif de consultation est obligatoire (200 caractères maximum).');
        if (diag && diag.value.trim().length > 2000) fail(diag, '2000 caractères maximum.');
        if (presc && presc.value.trim().length > 2000) fail(presc, '2000 caractères maximum.');
      } else if (kind === 'deactivate') {
        var pw = form.querySelector('[name="password"]');
        if (pw && pw.value === '') fail(pw, 'Le mot de passe est obligatoire pour confirmer.');
      }

      if (firstErr) {
        e.preventDefault();
        firstErr.focus();
      }
    });
  });
});
