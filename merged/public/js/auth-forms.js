(function () {
  const emailRx = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  const nameRx = /^[A-Za-zÀ-ÿ][A-Za-zÀ-ÿ '\-]{1,49}$/;
  const phoneRx = /^(\+216)?[0-9]{8}$/;

  function setErr(form, id, msg) {
    const errEl = form.querySelector('[data-for="' + id + '"]');
    if (errEl) errEl.textContent = msg || '';
    const input = form.querySelector('#' + id);
    if (input) input.classList.toggle('invalid', !!msg);
    return !msg;
  }

  function val(form, id) {
    const el = form.querySelector('#' + id);
    return el ? el.value.trim() : '';
  }

  const loginForm = document.getElementById('loginForm');
  if (loginForm) {
    loginForm.addEventListener('submit', function (e) {
      const email = val(loginForm, 'email');
      const pwEl = loginForm.querySelector('#password');
      const pw = pwEl ? pwEl.value : '';
      const okEmail = setErr(loginForm, 'email', emailRx.test(email) ? '' : 'Adresse e-mail invalide.');
      const okPw = setErr(loginForm, 'password', pw.length > 0 ? '' : 'Le mot de passe est obligatoire.');
      if (!okEmail || !okPw) e.preventDefault();
    });
  }

  const forgotForm = document.getElementById('forgotForm');
  if (forgotForm) {
    forgotForm.addEventListener('submit', function (e) {
      const email = val(forgotForm, 'email');
      if (!setErr(forgotForm, 'email', emailRx.test(email) ? '' : 'Adresse e-mail invalide.')) {
        e.preventDefault();
      }
    });
  }

  const resetForm = document.getElementById('resetForm');
  if (resetForm) {
    resetForm.addEventListener('submit', function (e) {
      const pw = (resetForm.querySelector('#password') || {}).value || '';
      const pwc = (resetForm.querySelector('#password_confirm') || {}).value || '';
      const ok1 = setErr(resetForm, 'password', pw.length >= 8 ? '' : 'Le mot de passe doit contenir au moins 8 caractères.');
      const ok2 = setErr(resetForm, 'password_confirm', pw === pwc ? '' : 'Les mots de passe ne correspondent pas.');
      if (!ok1 || !ok2) e.preventDefault();
    });
  }

  const oauthForm = document.getElementById('oauthProfileForm');
  if (oauthForm) {
    oauthForm.addEventListener('submit', function (e) {
      let ok = true;
      const check = function (id, cond, msg) {
        if (!setErr(oauthForm, id, cond ? '' : msg)) ok = false;
      };
      check('prenom', nameRx.test(val(oauthForm, 'prenom')), 'Prénom invalide (2 à 50 caractères).');
      check('nom', nameRx.test(val(oauthForm, 'nom')), 'Nom invalide (2 à 50 caractères).');
      const dob = val(oauthForm, 'date_naissance');
      const d = new Date(dob);
      const age = (Date.now() - d) / 31557600000;
      check('date_naissance', dob !== '' && !isNaN(d.getTime()) && d <= new Date() && age <= 120, 'Date de naissance invalide.');
      check('genre', ['homme', 'femme'].includes(val(oauthForm, 'genre')), 'Choisissez un genre.');
      check('telephone', phoneRx.test(val(oauthForm, 'telephone')), 'Numéro invalide (8 chiffres, +216 accepté).');
      check('hebergement', val(oauthForm, 'hebergement').length <= 150, "Lieu d'hébergement trop long (150 max).");
      if (!ok) e.preventDefault();
    });
  }
})();
