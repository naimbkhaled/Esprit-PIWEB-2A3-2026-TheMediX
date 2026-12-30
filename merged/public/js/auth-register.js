(function () {
  const form = document.getElementById('regForm');
  if (!form) return;

  const doctorBox = document.getElementById('doctorFields');
  const nameRx = /^[A-Za-zÀ-ÿ][A-Za-zÀ-ÿ '\-]{1,49}$/;
  const emailRx = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  const phoneRx = /^(\+216)?[0-9]{8}$/;

  const roleValue = function () {
    const checked = form.querySelector('input[name="role"]:checked');
    return checked ? checked.value : 'client';
  };
  const val = function (id) {
    const el = document.getElementById(id);
    return el ? el.value.trim() : '';
  };
  const setErr = function (id, msg) {
    const errEl = form.querySelector('[data-for="' + id + '"]');
    if (errEl) errEl.textContent = msg || '';
    const inputEl = document.getElementById(id);
    if (inputEl) inputEl.classList.toggle('invalid', !!msg);
  };

  const syncDoctorFields = function () {
    if (doctorBox) doctorBox.hidden = roleValue() !== 'medecin';
  };
  form.querySelectorAll('input[name="role"]').forEach(function (r) {
    r.addEventListener('change', syncDoctorFields);
  });
  syncDoctorFields();

  form.addEventListener('submit', function (e) {
    let ok = true;
    const check = function (id, cond, msg) {
      setErr(id, cond ? '' : msg);
      if (!cond) ok = false;
    };

    check('nom', nameRx.test(val('nom')), 'Nom invalide (lettres uniquement, 2 à 50 caractères).');
    check('prenom', nameRx.test(val('prenom')), 'Prénom invalide (lettres uniquement, 2 à 50 caractères).');

    const dob = val('date_naissance');
    const d = new Date(dob);
    const age = (Date.now() - d) / 31557600000;
    check('date_naissance', dob !== '' && !isNaN(d.getTime()) && d <= new Date() && age <= 120, 'Date de naissance invalide.');

    check('genre', val('genre') !== '', 'Choisissez un genre.');
    check('email', emailRx.test(val('email')), 'Adresse e-mail invalide.');
    check('telephone', phoneRx.test(val('telephone')), 'Numéro invalide (8 chiffres, +216 accepté).');
    check('hebergement', val('hebergement').length <= 150, "Lieu d'hébergement trop long (150 max).");

    if (roleValue() === 'medecin') {
      check('specialite', nameRx.test(val('specialite')), 'Spécialité invalide.');
      const fileEl = document.getElementById('preuve_identite');
      const f = fileEl && fileEl.files ? fileEl.files[0] : null;
      let msg = '';
      if (!f) msg = 'Ajoutez votre justificatif de médecin certifié.';
      else if (f.size > 5 * 1024 * 1024) msg = 'Fichier supérieur à 5 Mo.';
      else if (!['application/pdf', 'image/jpeg', 'image/png'].includes(f.type)) msg = 'Formats acceptés : PDF, JPG, PNG.';
      check('preuve_identite', msg === '', msg);
    }

    const pwEl = document.getElementById('password');
    const pwcEl = document.getElementById('password_confirm');
    if (pwEl) {
      check('password', pwEl.value.length >= 8, 'Le mot de passe doit contenir au moins 8 caractères.');
      if (pwcEl) {
        check('password_confirm', pwEl.value === pwcEl.value, 'Les mots de passe ne correspondent pas.');
      }
    }

    if (!ok) e.preventDefault();
  });
})();
